<?php

namespace App\Services\Employee;

use App\Enums\Company\CompanyStatus;
use App\Enums\Company\ContractStatus;
use App\Enums\Employee\BadgeEventStatus;
use App\Enums\Employee\BadgeStatus;
use App\Enums\Employee\EmployeeStatus;
use App\Enums\Request\RequestStatus;
use App\Enums\Request\RequestType;
use App\Models\Badge;
use App\Models\BadgeEvent;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmployeeApprovalService
{
    public function approveEmployee(Request $request, int $adminId)
    {
        return DB::transaction(function () use ($request, $adminId) {
            $employee = Employee::findOrFail($request->target_id);

            if ($employee->status !== EmployeeStatus::Pending) {
                throw ValidationException::withMessages(['employee' => 'This employee is not pending approval.']);
            }

            // Approve the employee
            $employee->update(['status' => EmployeeStatus::Active->value]);

            // Approve the badge if exists
            $badge = Badge::where('employee_id', $employee->id)->first();
            if ($badge) {
                $badge->update(['status' => BadgeStatus::Active->value]);

                BadgeEvent::create([
                    'badge_id' => $badge->id,
                    'created_by' => $adminId,
                    'event_type' => BadgeEventStatus::Issued->value,
                    'reason' => 'Employee approved and badge issued',
                ]);
            }

            // Update the request as approved
            $request->update([
                'status' => RequestStatus::Approved->value,
                'reviewed_by' => $adminId,
            ]);

            // Log the approval
            activity()
                ->performedOn($employee)
                ->causedBy($adminId)
                ->withProperties(['request_id' => $request->id])
                ->log('Employee approved');

            return $employee;
        });
    }

    public function rejectEmployee(Request $request, int $adminId, ?string $reason = null)
    {
        return DB::transaction(function () use ($request, $adminId, $reason) {
            $employee = Employee::findOrFail($request->target_id);

            if ($employee->status !== EmployeeStatus::Pending) {
                throw ValidationException::withMessages(['employee' => 'This employee is not pending approval.']);
            }

            // Reject the employee
            $employee->update(['status' => EmployeeStatus::Inactive->value]);

            // Reject the badge if exists
            $badge = Badge::where('employee_id', $employee->id)->first();
            if ($badge) {
                $badge->update(['status' => BadgeStatus::Inactive->value]);
                BadgeEvent::create([
                    'badge_id' => $badge->id,
                    'created_by' => $adminId,
                    'event_type' => BadgeEventStatus::Revoked->value,
                    'reason' => 'Employee rejected',
                ]);
            }

            // Update the request as rejected
            $request->update([
                'status' => RequestStatus::Rejected->value,
                'reviewed_by' => $adminId,
                'reason' => $reason,
            ]);

            // Log the rejection
            activity()
                ->performedOn($employee)
                ->causedBy($adminId)
                ->withProperties(['request_id' => $request->id, 'reason' => $reason])
                ->log('Employee rejected');

            return $employee;
        });
    }

    public function approveBadge(Request $request, int $adminId)
    {
        return DB::transaction(function () use ($request, $adminId) {
            $badge = Badge::findOrFail($request->target_id);

            if ($badge->status !== BadgeStatus::Pending->value) {
                throw ValidationException::withMessages(['badge' => 'This badge is not pending approval.']);
            }

            // Activate the badge
            $badge->update(['status' => BadgeStatus::Active->value]);

            // Record badge event
            BadgeEvent::create([
                'badge_id' => $badge->id,
                'created_by' => $adminId,
                'event_type' => BadgeEventStatus::Issued->value,
                'reason' => 'Badge approved and issued by admin',
            ]);

            // Mark request as approved
            $request->update([
                'status' => RequestStatus::Approved->value,
                'reviewed_by' => $adminId,
            ]);

            // Log activity
            activity()
                ->performedOn($badge)
                ->causedBy($adminId)
                ->withProperties(['request_id' => $request->id])
                ->log('Badge approved');

            return $badge;
        });
    }

    /**
     * Reject a badge request.
     */
    public function rejectBadge(Request $request, int $adminId, ?string $reason = null)
    {
        return DB::transaction(function () use ($request, $adminId, $reason) {
            $badge = Badge::findOrFail($request->target_id);

            if ($badge->status !== BadgeStatus::Pending->value) {
                throw ValidationException::withMessages(['badge' => 'This badge is not pending approval.']);
            }

            // Deactivate the badge
            $badge->update(['status' => BadgeStatus::Inactive->value]);

            // Record event as revoked
            BadgeEvent::create([
                'badge_id' => $badge->id,
                'created_by' => $adminId,
                'event_type' => BadgeEventStatus::Revoked->value,
                'reason' => $reason ?? 'Badge rejected by admin',
            ]);

            // Mark request as rejected
            $request->update([
                'status' => RequestStatus::Rejected->value,
                'reviewed_by' => $adminId,
                'reason' => $reason,
            ]);

            // Log activity
            activity()
                ->performedOn($badge)
                ->causedBy($adminId)
                ->withProperties(['request_id' => $request->id, 'reason' => $reason])
                ->log('Badge rejected');

            return $badge;
        });
    }

    public function approveEmployeeUpdate(Request $request, int $adminId)
    {
        return DB::transaction(function () use ($request, $adminId) {
            $employee = Employee::findOrFail($request->target_id);
            $data = $request->data;

            // Update employee with proposed changes
            $employee->update([
                // Relations
                'company_id' => $data['company_id'] ?? $employee->company_id,
                'data_entry_point_id' => $data['data_entry_point_id'] ?? $employee->data_entry_point_id,
                'previous_data_entry_point_id' => $data['previous_data_entry_point_id'] ?? $employee->previous_data_entry_point_id,

                // Identity
                'name' => $data['name'] ?? $employee->name,
                'birth_date' => $data['birth_date'] ?? $employee->birth_date,
                'birth_place' => $data['birth_place'] ?? $employee->birth_place,
                'nationality_id' => $data['nationality_id'] ?? $employee->nationality_id,

                // Personal details
                'marital_status' => $data['marital_status'] ?? $employee->marital_status, // enum: single, married, divorced, widowed
                'religion' => $data['religion'] ?? $employee->religion, // enum: none, christianity, islam, hinduism, buddhism, sikhism, judaism
                'job_title' => $data['job_title'] ?? $employee->job_title,
                'education_level' => $data['education_level'] ?? $employee->education_level, // enum: none, intermediate_diploma, high_diploma, bachelor, master, phd, higher_education

                // Passport
                'passport_number' => $data['passport_number'] ?? $employee->passport_number,
                'passport_issue_date' => $data['passport_issue_date'] ?? $employee->passport_issue_date,
                'passport_expiry_date' => $data['passport_expiry_date'] ?? $employee->passport_expiry_date,
                'passport_issue_place' => $data['passport_issue_place'] ?? $employee->passport_issue_place,

                // Addresses & phones
                'foreign_address' => $data['foreign_address'] ?? $employee->foreign_address,
                'foreign_phone' => $data['foreign_phone'] ?? $employee->foreign_phone,
                'local_address' => $data['local_address'] ?? $employee->local_address,
                'local_phone' => $data['local_phone'] ?? $employee->local_phone,

                // Visa
                'entry_date' => $data['entry_date'] ?? $employee->entry_date,
                'visa_number' => $data['visa_number'] ?? $employee->visa_number,
                'visa_type' => $data['visa_type'] ?? $employee->visa_type,
                'visa_issue_place' => $data['visa_issue_place'] ?? $employee->visa_issue_place,
                'visa_expiry_date' => $data['visa_expiry_date'] ?? $employee->visa_expiry_date,

                // Media
                'photo' => $data['photo'] ?? $employee->photo,

                // System fields
                'status' => $data['status'] ?? $employee->status, // enum: pending, active, inactive, revoked
            ]);

            // Approve the request
            $request->update([
                'status' => RequestStatus::Approved->value,
                'reviewed_by' => $adminId,
            ]);

            activity()
                ->performedOn($employee)
                ->causedBy($adminId)
                ->withProperties(['request_id' => $request->id])
                ->log('Employee info updated after request approval.');

            return $employee;
        });
    }

    public function rejectEmployeeUpdate(Request $request, int $adminId, ?string $reason = null)
    {
        return DB::transaction(function () use ($request, $adminId, $reason) {
            $employee = Employee::findOrFail($request->target_id);

            // Mark request as rejected
            $request->update([
                'status' => RequestStatus::Rejected->value,
                'reviewed_by' => $adminId,
                'reason' => $reason,
            ]);

            activity()
                ->performedOn($employee)
                ->causedBy($adminId)
                ->withProperties(['request_id' => $request->id, 'reason' => $reason])
                ->log('Employee info update request rejected.');

            return $employee;
        });
    }

    /**
     * Expire badges and companies based on contracts.
     */
    public function expireAll(): array
    {
        return DB::transaction(function () {
            $now = Carbon::today();
            $badgesExpired = 0;
            $contractsExpired = 0;
            $companiesExpired = 0;

            // Expire badges past their expiry date
            $badges = Badge::where('status', BadgeStatus::Active->value)
                ->where('expiry_date', '<', $now)
                ->get();

            foreach ($badges as $badge) {
                $badge->update(['status' => BadgeStatus::Expired->value]);

                BadgeEvent::create([
                    'badge_id' => $badge->id,
                    'created_by' => null, // system
                    'event_type' => BadgeEventStatus::Expired->value,
                    'reason' => 'Badge automatically expired',
                ]);

                $badgesExpired++;
            }

            // Expire contracts past end_date
            $contracts = Contract::where('status', ContractStatus::Active->value)
                ->where('end_date', '<', $now)
                ->get();

            foreach ($contracts as $contract) {
                $contract->update(['status' => ContractStatus::Expired->value]);
                $contractsExpired++;

                $company = $contract->company;

                if ($company && $company->status === CompanyStatus::Active->value) {
                    // Expire company
                    $company->update(['status' => CompanyStatus::Expired->value]);
                    $companiesExpired++;

                    // Expire all badges of this company
                    $companyBadges = $company->employees()
                        ->with('badges')
                        ->get()
                        ->pluck('badges')
                        ->flatten();

                    foreach ($companyBadges as $badge) {
                        if ($badge->status !== BadgeStatus::Expired->value) {
                            $badge->update(['status' => BadgeStatus::Expired->value]);

                            BadgeEvent::create([
                                'badge_id' => $badge->id,
                                'created_by' => null,
                                'event_type' => BadgeEventStatus::Expired->value,
                                'reason' => 'Badge expired due to company contract expiration',
                            ]);

                            $badgesExpired++;
                        }
                    }
                }
            }

            activity()
                ->causedBy(null)
                ->log("Expired {$badgesExpired} badges, {$contractsExpired} contracts, {$companiesExpired} companies.");

            return [
                'badges_expired' => $badgesExpired,
                'contracts_expired' => $contractsExpired,
                'companies_expired' => $companiesExpired,
            ];
        });
    }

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
                switch ($request->requestType->name) {
                    case RequestType::NewEmployee->value:
                        $this->approveEmployee($request, $adminId);
                        break;
                    case RequestType::EditEmployee->value:
                        $this->approveEmployeeUpdate($request, $adminId);
                        break;
                    case RequestType::RenewBadge->value:
                        $this->approveBadge($request, $adminId);
                        break;
                    default:
                        throw new \Exception("Unhandled request type: {$request->requestType->name}");
                }

                $results[$requestId] = ['success' => true, 'message' => 'Approved successfully'];
            } catch (\Throwable $e) {
                $results[$requestId] = ['success' => false, 'message' => $e->getMessage()];
            }
        }

        return $results;
    }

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
                switch ($request->requestType->name) {
                    case RequestType::NewEmployee->value:
                        $this->rejectEmployee($request, $adminId);
                        break;
                    case RequestType::EditEmployee->value:
                        $this->rejectEmployeeUpdate($request, $adminId, $reason);
                        break;
                    case RequestType::RenewBadge->value:
                        $this->rejectBadge($request, $adminId, $reason);
                        break;
                    default:
                        throw new \Exception("Unhandled request type: {$request->requestType->name}");
                }

                $results[$requestId] = ['success' => true, 'message' => 'Rejected successfully'];
            } catch (\Throwable $e) {
                $results[$requestId] = ['success' => false, 'message' => $e->getMessage()];
            }
        }

        return $results;
    }
}
