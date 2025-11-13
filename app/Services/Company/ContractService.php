<?php

namespace App\Services\Company;

use App\Enums\Company\ContractStatus;
use App\Enums\Request\RequestStatus;
use App\Enums\Request\RequestType;
use App\Models\Company;
use App\Models\Contract;
use App\Services\RequestService;
use Illuminate\Support\Facades\DB;

class ContractService
{
    protected $requestService;

    public function __construct(RequestService $requestService)
    {
        $this->requestService = $requestService;
    }

    /**
     * Create a new contract.
     *
     * @throws \Throwable
     */
    public function createContract(array $data): Contract
    {
        return DB::transaction(function () use ($data) {
            return Contract::create([
                'company_id' => $data['company_id'],
                'created_by' => $data['created_by'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'status' => ContractStatus::Pending->value, // Always pending until approved
            ]);
        });
    }

    /**
     * Submit a contract renewal request.
     *
     * @return array
     *
     * @throws \Throwable
     */
    public function submitRenewal(array $data, int $userId)
    {
        return DB::transaction(function () use ($data, $userId) {

            $companyId = $data['company_id'];

            // Step 1: Get the latest active contract
            $currentContract = Contract::where('company_id', $companyId)
                ->where('status', ContractStatus::Active->value)
                ->latest('end_date')
                ->first();

            // Step 2: Create a new pending contract
            $newContract = Contract::create([
                'company_id' => $companyId,
                'created_by' => $userId,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'status' => ContractStatus::Pending->value,
            ]);

            // Step 3: Create a renewal request
            $request = $this->requestService->createRequest(
                RequestType::RenewContract->id(),
                Contract::class,
                $newContract->id,
                $data
            );

            return [
                'new_contract' => $newContract,
                'current_contract' => $currentContract,
                'request' => $request,
            ];
        });
    }

    /**
     * Approve a pending contract renewal.
     *
     * @return Contract
     *
     * @throws \Throwable
     */
    public function approveRenewal(int $contractId, int $adminId)
    {
        return DB::transaction(function () use ($contractId, $adminId) {
            $contract = Contract::findOrFail($contractId);

            // Ensure it's pending before approval
            if ($contract->status !== ContractStatus::Pending->value) {
                throw new \Exception('Only pending contracts can be approved.');
            }

            // Step 1: Expire the previous active contract for the same company
            Contract::where('company_id', $contract->company_id)
                ->where('status', ContractStatus::Active->value)
                ->update([
                    'status' => ContractStatus::Expired->value,
                ]);

            // Step 2: Activate this one
            $contract->update([
                'status' => ContractStatus::Active->value,
            ]);

            // Step 3: Approve its associated request
            $request = $contract->requests()->latest()->first();
            $request?->update([
                'status' => RequestStatus::Approved->value,
                'reviewed_by' => $adminId,
            ]);

            return $contract;
        });
    }

    /**
     * Reject a pending contract renewal.
     *
     * @return bool
     *
     * @throws \Throwable
     */
    public function rejectRenewal(int $contractId, int $adminId, string $reason)
    {
        return DB::transaction(function () use ($contractId, $adminId, $reason) {
            $contract = Contract::findOrFail($contractId);

            // Ensure it's pending before rejection
            if ($contract->status !== ContractStatus::Pending->value) {
                throw new \Exception('Only pending contracts can be rejected.');
            }

            // Step 1: Mark contract as rejected
            $contract->update([
                'status' => ContractStatus::Rejected->value,
            ]);

            // Step 2: Update related request
            $request = $contract->requests()->latest()->first();
            $request?->update([
                'status' => RequestStatus::Rejected->value,
                'reviewed_by' => $adminId,
                'reason' => $reason,
            ]);

            return $contract;
        });
    }

    /**
     * Admin directly renews a company's contract (no request/approval needed)
     *
     * @return \App\Models\Contract
     *
     * @throws \Throwable
     */
    public function adminRenewContract(int $companyId, array $data, int $adminId)
    {
        return DB::transaction(function () use ($companyId, $data, $adminId) {
            $company = Company::with('contracts')->findOrFail($companyId);

            // Optionally expire old contract
            $company->contracts()
                ->where('status', 'active')
                ->update(['status' => 'expired']);

            // Create new active contract
            $contract = $this->createContract([
                'company_id' => $companyId,
                'created_by' => $adminId,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'status' => ContractStatus::Active->value,
            ]);

            activity()
                ->performedOn($company)
                ->causedBy($adminId)
                ->withProperties(['contract_id' => $contract->id])
                ->log('Company contract was renewed directly by admin.');

            return $contract;
        });
    }
}
