<?php

namespace App\Services\Company;

use App\Enums\Company\CompanyPersonRole;
use App\Enums\Company\CompanyPersonRoleStatus;
use App\Enums\Company\CompanyPersonStatus;
use App\Enums\Company\CompanyStatus;
use App\Enums\Company\ContractStatus;
use App\Enums\Request\RequestStatus;
use App\Enums\Request\RequestType;
use App\Models\Company;
use App\Models\CompanyPerson;
use App\Models\CompanyTransfer;
use App\Models\Request;
use App\Models\User;
use App\Services\RequestService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CompanyService
{
    protected RequestService $requestService;

    protected CompanyPersonService $companyPersonService;

    protected ContractService $contractService;

    public function __construct(RequestService $requestService, CompanyPersonService $companyPersonService, ContractService $contractService)
    {
        $this->requestService = $requestService;
        $this->companyPersonService = $companyPersonService;
        $this->contractService = $contractService;
    }

    /**
     * Get users created companies based on entry point
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Company>
     */
    public function getUserCompanies()
    {
        $user = Auth::user();

        // Get the entry points assigned to this user
        $entryPointId = $user->dataEntryPoint->pluck('id');

        // Fetch all companies for these entry points with relations
        return Company::with(['contracts', 'people.roles', 'transfers'])
            ->where('data_entry_point_id', $entryPointId)
            ->get();
    }

    /**
     * Get all users with their data
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, User>
     */
    public function getAllUsersWithRelatedData()
    {
        return User::with([
            'dataEntryPoints.companies.contracts',
            'dataEntryPoints.companies.people.roles',
            'dataEntryPoints.companies.transfers',
        ])->get();
    }

    /**
     * Show a specific company with its relations, ensuring user has access.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function showCompany(int $companyId, User $user): Company
    {
        $query = Company::with([
            'contracts',
            'people.roles',
            'transfers',
            'requests',
        ]);

        // Admin sees everything
        if ($user->isAdmin()) {
            return $query->findOrFail($companyId);
        }

        // Normal entry point user: limit access to their entry points
        $entryPointId = $user->dataEntryPoint->pluck('id');

        return $query
            ->where('id', $companyId)
            ->where('data_entry_point_id', $entryPointId)
            ->whereIn('status', [
                CompanyStatus::Pending->value,
                CompanyStatus::Active->value,
                CompanyStatus::Rejected->value,
                CompanyStatus::Expired->value,
            ])
            ->firstOrFail();
    }

    /**
     * Create a new company and log a request.
     *
     * @throws \Throwable
     */
    public function createCompany(array $data, int $userId): array
    {
        return DB::transaction(function () use ($data, $userId) {
            // Step 1: Create company
            $company = Company::create([
                'nationality_id' => $data['nationality_id'] ?? null,
                'data_entry_point_id' => $data['data_entry_point_id'] ?? null,
                'previous_data_entry_point_id' => $data['previous_data_entry_point_id'] ?? null,
                'created_by' => $userId,

                'registration_number' => $data['registration_number'],
                'name_en' => $data['name_en'],
                'name_ar' => $data['name_ar'],

                'branches' => $data['branches'] ?? null,
                'projects' => $data['projects'] ?? null,
                'address' => $data['address'] ?? null,
                'price' => $data['price'] ?? null,
                'status' => CompanyStatus::Pending->value,
            ]);

            // Step 2: Create company people (manager and agent)
            $managerData = $data['manager'];
            $agentData = $data['agent'];

            if ($managerData['passport_number'] === $agentData['passport_number']) {
                // Same person
                $person = $this->companyPersonService->updateOrCreatePersonWithRoles([
                    'company_id' => $company->id,
                    'created_by' => $userId,
                    'nationality_id' => $managerData['nationality_id'],
                    'name' => $managerData['name'],
                    'passport_number' => $managerData['passport_number'],
                    'roles' => [CompanyPersonRole::Manager->value, CompanyPersonRole::Agent->value],
                    'status' => CompanyPersonStatus::Pending->value,
                ]);
                $manager = $agent = $person;
            } else {
                // Different people
                $manager = $this->companyPersonService->updateOrCreatePersonWithRoles([
                    'company_id' => $company->id,
                    'created_by' => $userId,
                    'nationality_id' => $managerData['nationality_id'],
                    'name' => $managerData['name'],
                    'passport_number' => $managerData['passport_number'],
                    'roles' => [CompanyPersonRole::Manager->value],
                    'status' => CompanyPersonStatus::Pending->value,
                ]);

                $agent = $this->companyPersonService->updateOrCreatePersonWithRoles([
                    'company_id' => $company->id,
                    'created_by' => $userId,
                    'nationality_id' => $agentData['nationality_id'],
                    'name' => $agentData['name'],
                    'passport_number' => $agentData['passport_number'],
                    'roles' => [CompanyPersonRole::Agent->value],
                    'status' => CompanyPersonStatus::Pending->value,
                ]);
            }

            // Step 3: Create a contract
            $contract = $this->contractService->createContract([
                'company_id' => $company->id,
                'created_by' => $userId,
                'start_date' => $data['contract']['start_date'],
                'end_date' => $data['contract']['end_date'],
            ]);

            // Step 4: Log request using RequestService
            $request = $this->requestService->createRequest(
                RequestType::NewCompany->id(),
                Company::class,
                $company->id,
                $data
            );

            // TODO: Add Financial Record with pending status

            return [
                'company' => $company,
                'manager' => $manager,
                'agent' => $agent,
                'request' => $request,
            ];
        });
    }

    /**
     * Approve a company request.
     *
     * @param  Request  $request
     * @param  int  $adminId
     *
     * @throws \Throwable
     */
    public function updateRejectedCompany(int $companyId, array $data, int $userId): array
    {
        return DB::transaction(function () use ($companyId, $data, $userId) {

            // Step 1: Fetch the rejected company
            $company = Company::where('id', $companyId)
                ->where('status', CompanyStatus::Rejected->value)
                ->firstOrFail();

            // Step 2: Update company details
            $company->update([
                // Foreign keys (nullable)
                'nationality_id' => $data['nationality_id'] ?? $company->nationality_id,
                'data_entry_point_id' => $data['data_entry_point_id'] ?? $company->data_entry_point_id,
                'previous_data_entry_point_id' => $data['previous_data_entry_point_id'] ?? $company->previous_data_entry_point_id,

                // Legal information (required at creation, but keep current if not provided)
                'registration_number' => $data['registration_number'] ?? $company->registration_number,
                'name_en' => $data['name_en'] ?? $company->name_en,
                'name_ar' => $data['name_ar'] ?? $company->name_ar,

                // Optional fields
                'branches' => $data['branches'] ?? $company->branches,
                'projects' => $data['projects'] ?? $company->projects,
                'address' => $data['address'] ?? $company->address,
                'price' => $data['price'] ?? $company->price,

                // Default / auto-managed fields
                'status' => CompanyStatus::Pending->value,
            ]);

            // Step 3: Update company people (manager & agent)
            $managerData = $data['manager'];
            $agentData = $data['agent'];

            // Handle same person case
            if ($managerData['passport_number'] === $agentData['passport_number']) {
                $person = $this->companyPersonService->updateOrCreatePersonWithRoles([
                    'company_id' => $company->id,
                    'created_by' => $userId,
                    'nationality_id' => $managerData['nationality_id'],
                    'name' => $managerData['name'],
                    'passport_number' => $managerData['passport_number'],
                    'roles' => [CompanyPersonRole::Manager->value, CompanyPersonRole::Agent->value],
                    'status' => CompanyPersonStatus::Pending->value,
                ]);
                $manager = $agent = $person;
            } else {
                // Different people
                $manager = $this->companyPersonService->updateOrCreatePersonWithRoles([
                    'company_id' => $company->id,
                    'created_by' => $userId,
                    'nationality_id' => $managerData['nationality_id'],
                    'name' => $managerData['name'],
                    'passport_number' => $managerData['passport_number'],
                    'roles' => [CompanyPersonRole::Manager->value],
                    'status' => CompanyPersonStatus::Pending->value,
                ]);

                $agent = $this->companyPersonService->updateOrCreatePersonWithRoles([
                    'company_id' => $company->id,
                    'created_by' => $userId,
                    'nationality_id' => $agentData['nationality_id'],
                    'name' => $agentData['name'],
                    'passport_number' => $agentData['passport_number'],
                    'roles' => [CompanyPersonRole::Agent->value],
                    'status' => CompanyPersonStatus::Pending->value,
                ]);
            }

            // Step 4: Update contract
            if (isset($data['contract'])) {
                $company->contracts()
                    ->where('status', ContractStatus::Rejected->value)
                    ->update([
                        'start_date' => $data['contract']['start_date'],
                        'end_date' => $data['contract']['end_date'],
                        'status' => ContractStatus::Pending->value,
                    ]);
            }

            // Step 5: Log a new request for the update
            $request = $this->requestService->createRequest(
                RequestType::EditCompany->id(),
                Company::class,
                $company->id,
                $data
            );

            // log this action for auditing
            activity()
                ->performedOn($company)
                ->causedBy($userId)
                ->log('Rejected company details were updated and resubmitted for approval.');

            // TODO: Add Financial Record with pending status

            return [
                'company' => $company,
                'manager' => $manager,
                'agent' => $agent,
                'request' => $request,
            ];
        });
    }

    /**
     * Add a pending manager to a company and log a request.
     *
     * @throws \Throwable
     */
    public function addPendingManager(array $data, int $userId): array
    {
        $person = $this->companyPersonService->updateOrCreatePersonWithRoles([
            'company_id' => $data['company_id'],
            'created_by' => $userId,
            'nationality_id' => $data['nationality_id'],
            'name' => $data['name'],
            'passport_number' => $data['passport_number'],
            'roles' => [CompanyPersonRole::Manager->value],
            'status' => CompanyPersonStatus::Pending->value,
        ]);

        // Create a request for approval
        $request = $this->requestService->createRequest(
            RequestType::ReplaceManager->id(),
            CompanyPerson::class,
            $person->id,
            $data
        );

        return [
            'person' => $person,
            'request' => $request,
        ];
    }

    /**
     * Add a pending agent to a company and log a request.
     *
     * @throws \Throwable
     */
    public function addPendingAgent(array $data, int $userId): array
    {
        $person = $this->companyPersonService->updateOrCreatePersonWithRoles([
            'company_id' => $data['company_id'],
            'created_by' => $userId,
            'nationality_id' => $data['nationality_id'],
            'name' => $data['name'],
            'passport_number' => $data['passport_number'],
            'roles' => [CompanyPersonRole::Agent->value],
            'status' => CompanyPersonStatus::Pending->value,
        ]);

        // Create a request for approval
        $request = $this->requestService->createRequest(
            RequestType::ReplaceAgent->id(),
            CompanyPerson::class,
            $person->id,
            $data
        );

        return [
            'person' => $person,
            'request' => $request,
        ];
    }

    /**
     * Resubmit or update a manager/agent role and log a request.
     *
     * @throws \Throwable
     */
    public function resubmitOrUpdateRole(array $data, int $userId, string $role): array
    {
        return DB::transaction(function () use ($data, $userId, $role) {
            $person = CompanyPerson::with('roles')->findOrFail($data['company_person_id']);
            $roleEnum = CompanyPersonRole::tryFrom($role);

            if (! $roleEnum) {
                throw new \Exception('Invalid role type.');
            }

            // Step 1: Update person info
            $person->update([
                'name' => $data['name'] ?? $person->name,
                'passport_number' => $data['passport_number'] ?? $person->passport_number,
                'nationality_id' => $data['nationality_id'] ?? $person->nationality_id,
                'created_by' => $userId,
                'status' => CompanyPersonStatus::Pending->value, // always pending after update
                'rejection_reason' => null,
            ]);

            // Step 2: Update or create the role as Pending again
            $personRole = $person->roles()->updateOrCreate(
                ['role' => $roleEnum->value],
                ['status' => CompanyPersonRoleStatus::Pending->value]
            );

            // Step 3: Create or update a request record
            $requestType = match ($roleEnum) {
                CompanyPersonRole::Manager => RequestType::ReplaceManager->id(),
                CompanyPersonRole::Agent => RequestType::ReplaceAgent->id(),
                default => throw new \Exception('Unsupported role type.')
            };

            // Create new request entry
            $request = $this->requestService->createRequest(
                $requestType,
                CompanyPerson::class,
                $person->id,
                $data
            );

            return [
                'person' => $person->load('roles'),
                'role' => $personRole,
                'request' => $request,
            ];
        });
    }

    /**
     * Request to update a company's info (requires approval)
     *
     * @return \App\Models\Request
     */
    public function requestCompanyUpdate(int $companyId, array $data, int $userId)
    {
        $company = Company::findOrFail($companyId);

        // Prevent duplicate pending requests for same company
        $existingRequest = Request::where('target_type', Company::class)
            ->where('target_id', $companyId)
            ->where('status', RequestStatus::Pending->value)
            ->first();

        if ($existingRequest) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'request' => 'There is already a pending request for this company.',
            ]);
        }

        // Create the request with proposed changes
        return Request::create([
            'request_type_id' => RequestType::EditCompany->id(),
            'target_type' => Company::class,
            'target_id' => $company->id,
            'data' => json_encode($data), // proposed changes
            'status' => RequestStatus::Pending->value,
            'submitted_by' => $userId,
        ]);
    }

    /**
     * Soft delete a company and all its related entities.
     *
     * TODO: Consider deleting any related models
     *
     * @throws \Throwable
     */
    public function deleteCompany(int $companyId, int $adminId): Company
    {
        return DB::transaction(function () use ($companyId) {
            $company = Company::with(['people.roles', 'contracts', 'requests'])->findOrFail($companyId);

            // Soft delete related roles
            foreach ($company->people as $person) {
                $person->roles()->delete();
            }

            // Soft delete related people
            $company->people()->delete();

            // Soft delete contracts
            $company->contracts()->delete();

            // Finally, soft delete the company
            $company->delete();

            return $company;
        });
    }

    /**
     * Force deactivate a company, overriding its status and contract conditions.
     *
     * @throws \Throwable
     */
    public function forceDeactivateCompany(int $companyId, int $adminId): Company
    {
        return DB::transaction(function () use ($companyId, $adminId) {
            $company = Company::with('contracts')->findOrFail($companyId);

            // Check if company is active and has an active contract
            $hasActiveContract = $company->contracts()
                ->where('status', ContractStatus::Active->value)
                ->exists();

            if ($company->status !== CompanyStatus::Active->value || ! $hasActiveContract) {
                throw new \Exception('Company cannot be force deactivated because it is not currently active with a valid contract.');
            }

            $company->update([
                'force_inactive' => true,
            ]);

            // log this action for auditing
            activity()
                ->performedOn($company)
                ->causedBy($adminId)
                ->log('Company was forcefully deactivated by admin.');

            return $company;
        });
    }

    /**
     * Force deactivate a company, overriding its status and contract conditions.
     *
     * @throws \Throwable
     */
    public function forceActivateCompany(int $companyId, int $adminId): Company
    {
        return DB::transaction(function () use ($companyId, $adminId) {
            $company = Company::with('contracts')->findOrFail($companyId);

            // Ensure contract is still valid
            $hasActiveContract = $company->contracts()
                ->where('status', ContractStatus::Active->value)
                ->exists();

            if ($company->status !== CompanyStatus::Active->value && ! $hasActiveContract) {
                throw new \Exception('Company cannot be reactivated because it has no active contract.');
            }

            $company->update([
                'force_inactive' => false,
            ]);

            // log this action for auditing
            activity()
                ->performedOn($company)
                ->causedBy($adminId)
                ->log('Company was reactivated by admin.');

            return $company;
        });
    }

    /**
     * Move a company from entry point to another entry point
     *
     * @param  mixed  $reason
     *
     * @throws \Throwable
     */
    public function moveToAnotherEntryPoint(int $companyId, int $toPointId, int $adminId, ?string $reason = null): Company
    {
        return DB::transaction(function () use ($companyId, $toPointId, $adminId, $reason) {
            $company = Company::findOrFail($companyId);

            if ($company->data_entry_point_id === $toPointId) {
                throw new \InvalidArgumentException('Company is already in this entry point.');
            }

            // Record the transfer
            CompanyTransfer::create([
                'company_id' => $company->id,
                'from_point_id' => $company->data_entry_point_id,
                'to_point_id' => $toPointId,
                'moved_by' => $adminId,
                'reason' => $reason,
            ]);

            // Update the company
            $company->update([
                'previous_data_entry_point_id' => $company->data_entry_point_id,
                'data_entry_point_id' => $toPointId,
            ]);

            // activity log
            activity()
                ->performedOn($company)
                ->causedBy($adminId)
                ->withProperties([
                    'from' => $company->previous_data_entry_point_id,
                    'to' => $toPointId,
                ])
                ->log('Company moved to another data entry point.');

            return $company;
        });
    }

    /**
     * Get all companies with their relations, paginated for admin view.
     *
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getAllCompaniesPaginatedForAdmin(int $perPage = 15)
    {
        return Company::with([
            'contracts',
            'people.roles',
            'transfers',
            'dataEntryPoint',
            'previousDataEntryPoint',
        ])->paginate($perPage);
    }

    /**
     * Admin directly updates company info (no request/approval needed)
     */
    public function adminUpdateCompany(int $companyId, array $data, int $adminId): Company
    {
        return DB::transaction(function () use ($companyId, $data, $adminId) {
            $company = Company::findOrFail($companyId);

            $company->update([
                'nationality_id' => $data['nationality_id'] ?? $company->nationality_id,
                'data_entry_point_id' => $data['data_entry_point_id'] ?? $company->data_entry_point_id,
                'previous_data_entry_point_id' => $data['previous_data_entry_point_id'] ?? $company->previous_data_entry_point_id,
                'registration_number' => $data['registration_number'] ?? $company->registration_number,
                'name_en' => $data['name_en'] ?? $company->name_en,
                'name_ar' => $data['name_ar'] ?? $company->name_ar,
                'branches' => $data['branches'] ?? $company->branches,
                'projects' => $data['projects'] ?? $company->projects,
                'address' => $data['address'] ?? $company->address,
                'price' => $data['price'] ?? $company->price,
                'status' => $data['status'] ?? $company->status,
            ]);

            activity()
                ->performedOn($company)
                ->causedBy($adminId)
                ->log('Company details were directly updated by admin.');

            return $company->refresh();
        });
    }
}
