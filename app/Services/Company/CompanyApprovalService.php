<?php

namespace App\Services\Company;

// use App\Enums\Company\CompanyPersonRole;

use App\Enums\Company\CompanyPersonRole as ECompanyPersonRole;
use App\Enums\Company\CompanyPersonRoleStatus;
use App\Enums\Company\CompanyPersonStatus;
use App\Enums\Company\CompanyStatus;
use App\Enums\Company\ContractStatus;
use App\Enums\Request\RequestStatus;
use App\Enums\Request\RequestType;
use App\Models\Company;
use App\Models\CompanyPerson;
use App\Models\CompanyPersonRole;
use App\Models\Request;
use Illuminate\Support\Facades\DB;

class CompanyApprovalService
{
    /**
     * Approve a company request.
     *
     * @throws \Throwable
     */
    public function approveCompany(Request $request, int $adminId): bool
    {
        DB::transaction(function () use ($request, $adminId) {

            // Get the target company
            $company = Company::findOrFail($request->target_id);

            // Step 1: Approve the company
            $company->update([
                'status' => CompanyStatus::Active->value,
            ]);

            // Step 2: Approve all company people
            $company->people()->update([
                'status' => CompanyPersonStatus::Active->value,
            ]);

            // Step 3: Approve all roles of company people
            foreach ($company->people as $person) {
                $person->roles()->update([
                    'status' => CompanyPersonRoleStatus::Active->value,
                ]);
            }

            // Step 4: Approve all contracts (only approve pending contracts which is the first created one)
            $company->contracts()
                ->where('status', ContractStatus::Pending->value)
                ->update(['status' => ContractStatus::Active->value]);

            // Step 5: Update request as approved
            $request->update([
                'status' => RequestStatus::Approved->value,
                'reviewed_by' => $adminId,
            ]);

            activity()
                ->performedOn($company)
                ->causedBy($adminId)
                ->withProperties(['request_id' => $request->id])
                ->log('Company approved.');

            // TODO: Activate Financial Record with active status
        });

        return true;
    }

    /**
     * Reject a company request.
     *
     * @throws \Throwable
     */
    public function rejectCompany(Request $request, int $adminId, ?string $reason = null): bool
    {
        DB::transaction(function () use ($request, $adminId, $reason) {

            // Get the target company
            $company = Company::findOrFail($request->target_id);

            // Step 1: Reject company
            $company->update([
                'status' => CompanyStatus::Rejected->value,
            ]);

            // Step 2: Reject all company people
            $company->people()->update([
                'status' => CompanyPersonStatus::Inactive->value,
            ]);

            // Step 3: Reject all roles
            foreach ($company->people as $person) {
                $person->roles()->update([
                    'status' => CompanyPersonRoleStatus::Inactive->value,
                ]);
            }

            // Step 4: Reject contracts (only reject pending contracts which is the first created one)
            $company->contracts()
                ->where('status', ContractStatus::Pending->value)
                ->update(['status' => ContractStatus::Rejected->value]);

            // Step 5: Update request
            $request->update([
                'status' => RequestStatus::Rejected->value,
                'reviewed_by' => $adminId,
                'reason' => $reason,
            ]);

            activity()
                ->performedOn($company)
                ->causedBy($adminId)
                ->withProperties(['request_id' => $request->id, 'reason' => $reason])
                ->log('Company rejected.');

            // TODO: Reject Financial Record with rejected status
        });

        return true;
    }

    /**
     * Approve a pending person (Manager or Agent).
     *
     * @throws \Throwable
     */
    public function approvePendingRole(int $companyPersonId, int $adminId, ECompanyPersonRole $role): CompanyPerson
    {
        return DB::transaction(function () use ($companyPersonId, $adminId, $role) {
            $person = CompanyPerson::with('roles')->findOrFail($companyPersonId);
            $companyId = $person->company_id;

            // Step 1: Deactivate current active person with same role in company
            CompanyPersonRole::whereHas('person', fn ($q) => $q->where('company_id', $companyId))
                ->where('role', $role->value)
                ->where('status', CompanyPersonRoleStatus::Active->value)
                ->update(['status' => CompanyPersonRoleStatus::Inactive->value]);

            // Step 2: Approve new role
            $personRole = $person->roles()->where('role', $role->value)->first();
            if ($personRole) {
                $personRole->update(['status' => CompanyPersonRoleStatus::Active->value]);
            }

            // Step 3: Activate person
            $person->update(['status' => CompanyPersonStatus::Active->value]);

            // Step 4: Mark related request as approved
            $request = $person->requests()->latest()->first();
            $request?->update([
                'status' => RequestStatus::Approved->value,
                'reviewed_by' => $adminId,
            ]);

            return $person->refresh()->load('roles');
        });
    }

    /**
     * Reject a pending person (Manager or Agent).
     *
     * @throws \Throwable
     */
    public function rejectPendingRole(int $companyPersonId, int $adminId, ECompanyPersonRole $role, string $reason): CompanyPerson
    {
        return DB::transaction(function () use ($companyPersonId, $adminId, $role, $reason) {
            $person = CompanyPerson::with('roles')->findOrFail($companyPersonId);

            // Step 1: Deactivate person
            $person->update([
                'status' => CompanyPersonStatus::Inactive->value,
                'rejection_reason' => $reason,
            ]);

            // Step 2: Mark role as inactive
            $personRole = $person->roles()->where('role', $role->value)->first();
            if ($personRole) {
                $personRole->update(['status' => CompanyPersonRoleStatus::Inactive->value]);
            }

            // Step 3: Mark related request as rejected
            $request = $person->requests()->latest()->first();
            $request?->update([
                'status' => RequestStatus::Rejected->value,
                'reviewed_by' => $adminId,
                'reason' => $reason,
            ]);

            return $person->load('roles');
        });
    }

    public function approveCompanyUpdate(Request $request, int $adminId)
    {
        return DB::transaction(function () use ($request, $adminId) {
            $company = Company::findOrFail($request->target_id);
            $data = $request->data;

            // Update company with proposed changes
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

            // Approve the request
            $request->update([
                'status' => \App\Enums\Request\RequestStatus::Approved->value,
                'reviewed_by' => $adminId,
            ]);

            activity()
                ->performedOn($company)
                ->causedBy($adminId)
                ->withProperties(['request_id' => $request->id])
                ->log('Company info updated after request approval.');

            return $company;
        });
    }

    public function rejectCompanyUpdate(Request $request, int $adminId, ?string $reason = null)
    {
        return DB::transaction(function () use ($request, $adminId, $reason) {
            $company = Company::findOrFail($request->target_id);

            // Mark request as rejected
            $request->update([
                'status' => RequestStatus::Rejected->value,
                'reviewed_by' => $adminId,
                'reason' => $reason,
            ]);

            activity()
                ->performedOn($company)
                ->causedBy($adminId)
                ->withProperties(['request_id' => $request->id, 'reason' => $reason])
                ->log('Company info update request rejected.');

            return $company;
        });
    }

    /**
     * Approve multiple company-related requests.
     */
    public function approve(array $requestIds, int $adminId): array
    {
        $results = [];

        foreach ($requestIds as $requestId) {
            $request = Request::with('requestType')->find($requestId);

            if (! $request) {
                $results[$requestId] = ['success' => false, 'message' => 'Request not found'];

                continue;
            }

            try {
                DB::transaction(function () use ($request, $adminId) {
                    switch ($request->requestType->name) {
                        case RequestType::NewCompany->value:
                            $this->approveCompany($request, $adminId);
                            break;

                        case RequestType::EditCompany->value:
                            $this->approveCompanyUpdate($request, $adminId);
                            break;

                        case RequestType::ReplaceManager->value:
                        case RequestType::ReplaceAgent->value:
                            $role = $request->requestType->name === RequestType::ReplaceManager->value
                                ? \App\Enums\Company\CompanyPersonRole::Manager
                                : \App\Enums\Company\CompanyPersonRole::Agent;

                            $this->approvePendingRole($request->target_id, $adminId, $role);
                            break;

                        default:
                            throw new \Exception("Unhandled request type: {$request->requestType->name}");
                    }
                });

                $results[$requestId] = ['success' => true, 'message' => 'Approved successfully'];

            } catch (\Throwable $e) {
                $results[$requestId] = [
                    'success' => false,
                    'message' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    /**
     * Reject multiple company-related requests.
     */
    public function reject(array $requestIds, int $adminId, ?string $reason = null): array
    {
        $results = [];

        foreach ($requestIds as $requestId) {
            $request = Request::with('requestType')->find($requestId);

            if (! $request) {
                $results[$requestId] = ['success' => false, 'message' => 'Request not found'];

                continue;
            }

            try {
                DB::transaction(function () use ($request, $adminId, $reason) {
                    switch ($request->requestType->name) {
                        case RequestType::NewCompany->value:
                            $this->rejectCompany($request, $adminId, $reason);
                            break;

                        case RequestType::EditCompany->value:
                            $this->rejectCompanyUpdate($request, $adminId, $reason);
                            break;

                        case RequestType::ReplaceManager->value:
                        case RequestType::ReplaceAgent->value:
                            $role = $request->requestType->name === RequestType::ReplaceManager->value
                                ? \App\Enums\Company\CompanyPersonRole::Manager
                                : \App\Enums\Company\CompanyPersonRole::Agent;

                            $this->rejectPendingRole($request->target_id, $adminId, $role, $reason);
                            break;

                        default:
                            throw new \Exception("Unhandled request type: {$request->requestType->name}");
                    }
                });

                $results[$requestId] = ['success' => true, 'message' => 'Rejected successfully'];

            } catch (\Throwable $e) {
                $results[$requestId] = [
                    'success' => false,
                    'message' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }
}
