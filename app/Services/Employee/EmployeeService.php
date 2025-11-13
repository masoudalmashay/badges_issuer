<?php

namespace App\Services\Employee;

use App\Enums\Company\CompanyStatus;
use App\Enums\Employee\BadgeEventStatus;
use App\Enums\Employee\BadgeStatus;
use App\Enums\Employee\EmployeeStatus;
use App\Enums\Request\RequestStatus;
use App\Enums\Request\RequestType;
use App\Models\Badge;
use App\Models\BadgeEvent;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Request;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EmployeeService
{
    /**
     * Get employee details (optionally restricted by entry data user)
     *
     * @return Employee
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function getEmployeeDetails(int $employeeId, ?int $userId = null)
    {
        $query = Employee::with([
            'company',
            'nationality',
            'badges' => fn ($q) => $q->latest('created_at'),
            'badges.events' => fn ($q) => $q->latest('created_at'),
        ]);

        if ($userId) {
            $user = User::findOrFail($userId);
            $query->where('data_entry_point_id', $user->data_entry_point_id);
        }

        return $query->findOrFail($employeeId);
    }

    /**
     * Get active badge of an employee (optionally restricted by entry data user)
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function getActiveBadge(int $employeeId, ?int $userId = null): ?Badge
    {
        $query = Badge::where('employee_id', $employeeId)
            ->where('status', BadgeStatus::Active->value);

        if ($userId) {
            $user = User::findOrFail($userId);
            $query->whereHas('employee', fn ($q) => $q->where('data_entry_point_id', $user->data_entry_point_id));
        }

        return $query->first();
    }

    public function getBadgeHistory(int $employeeId, ?int $userId = null)
    {
        $query = Badge::with(['events' => fn ($q) => $q->latest('created_at')])
            ->where('employee_id', $employeeId)
            ->orderBy('created_at', 'desc');

        // Apply data entry restriction if userId is provided
        if ($userId) {
            $user = User::findOrFail($userId);

            $query->whereHas('employee', function ($q) use ($user) {
                $q->where('data_entry_point_id', $user->data_entry_point_id);
            });
        }

        return $query->get();
    }

    public function createEmployee(array $data, int $userId): Employee
    {
        return DB::transaction(function () use ($data, $userId) {
            $company = Company::findOrFail($data['employee']['company_id']);

            // Only active companies (not force-inactive) can have employees
            if ($company->status !== CompanyStatus::Active || $company->force_inactive) {
                throw ValidationException::withMessages([
                    'company_id' => 'Cannot add employees to an inactive or suspended company.',
                ]);
            }

            // Step 1: Check if active (non-deleted) employee with same passport exists
            $activeExists = Employee::withTrashed()
                ->where('passport_number', $data['employee']['passport_number'])
                ->whereNull('deleted_at')
                ->exists();

            if ($activeExists) {
                throw ValidationException::withMessages([
                    'passport_number' => 'An employee with this passport number already exists.',
                ]);
            }

            // Step 2: Proceed even if a soft-deleted one exists
            // Mark as pending until approved
            $data['employee']['status'] = EmployeeStatus::Pending->value;
            $data['employee']['created_by'] = $userId;
            $employee_data = $data['employee'] ?? null;
            $employee = Employee::create($employee_data);

            $badge_data = $data['badge'] ?? null;

            // Create badge in pending status
            $badge = Badge::create([
                'employee_id' => $employee->id,
                'data_entry_point_id' => $company->data_entry_point_id,
                'created_by' => $userId,

                'badge_number' => $this->generateBadgeNumber($employee),
                'qr_code' => Str::uuid(),

                'employee_snapshot' => json_encode($employee->toArray()),

                'issue_date' => $badge_data['issue_date'],
                'expiry_date' => $badge_data['expiry_date'],

                'status' => BadgeStatus::Pending->value,
                'current_workplace' => $company->name_en ?? null,
            ]);

            // Create request for approval
            Request::create([
                'request_type_id' => RequestType::NewEmployee->id(),
                'target_type' => Employee::class,
                'target_id' => $employee->id,
                'data' => json_encode($data),
                'status' => EmployeeStatus::Pending->value,
                'submitted_by' => Auth::id(),
            ]);

            // Log the creation
            activity()
                ->performedOn($employee)
                ->causedBy(Auth::user())
                ->withProperties(['action' => 'created'])
                ->log('Employee created');

            return $employee;
        });
    }

    public function updateRejectedEmployee(int $employeeId, array $data, int $userId, int $adminId)
    {
        return DB::transaction(function () use ($employeeId, $data, $userId, $adminId) {

            // Step 1: Fetch the rejected employee
            $employee = Employee::where('id', $employeeId)
                ->where('status', EmployeeStatus::Inactive->value)
                ->firstOrFail();

            // Step 2: Update employee details
            $employee->update([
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
                'status' => EmployeeStatus::Pending->value, // pending / active / inactive / revoked
            ]);

            // Step 3: Update the employee's badge if exists
            $badge = $employee->badges()->first();
            if ($badge) {
                $badge->update([
                    'status' => BadgeStatus::Pending->value,
                    'employee_snapshot' => json_encode($employee->toArray()),
                    'issue_date' => $data['badge']['issue_date'] ?? $badge->issue_date,
                    'expiry_date' => $data['badge']['expiry_date'] ?? $badge->expiry_date,
                ]);

                BadgeEvent::create([
                    'badge_id' => $badge->id,
                    'created_by' => $adminId,
                    'event_type' => BadgeEventStatus::Resubmitted->value,
                    'reason' => 'Employee resubmitted after rejection',
                ]);
            }

            // Step 4: Create a new request for approval
            $request = Request::create([
                'request_type_id' => RequestType::EditEmployee->id(),
                'target_type' => Employee::class,
                'target_id' => $employee->id,
                'data' => json_encode($data),
                'status' => EmployeeStatus::Pending->value,
                'submitted_by' => $userId,
            ]);

            // Log the update
            activity()
                ->performedOn($employee)
                ->causedBy($userId)
                ->withProperties(['action' => 'updated', 'request_id' => $request->id])
                ->log('Rejected employee updated and resubmitted for approval');

            return [
                'employee' => $employee,
                'badge' => $badge,
                'request' => $request,
            ];
        });
    }

    public function renewBadge(Badge $badge, array $data, int $userId)
    {
        if (! in_array($badge->status, [BadgeStatus::Active->value, BadgeStatus::Expired->value])) {
            throw ValidationException::withMessages([
                'badge' => 'Only active or expired badges can be renewed.',
            ]);
        }

        $expiresAt = Carbon::parse($badge->expiry_date);
        $isExpired = $expiresAt->isPast();
        $isExpiringSoon = $expiresAt->isFuture() && $expiresAt->diffInDays(now()) <= 10;

        if (! $isExpired && ! $isExpiringSoon) {
            throw ValidationException::withMessages([
                'badge' => 'Badge is not yet eligible for renewal.',
            ]);
        }

        return DB::transaction(function () use ($badge, $data, $userId) {
            $oldExpiry = $badge->expiry_date;

            // The new dates come from the form/request data
            $newIssue = $data['issue_date'];
            $newExpiry = $data['expiry_date'];

            // Temporarily set badge to pending until approved
            $badge->update([
                'issue_date' => $newIssue,
                'expiry_date' => $newExpiry,
                'status' => BadgeStatus::Pending->value,
            ]);

            // Create a renewal request (awaiting approval)
            $request = Request::create([
                'request_type_id' => RequestType::RenewBadge->id(),
                'target_type' => Badge::class,
                'target_id' => $badge->id,
                'data' => json_encode($data),
                'status' => RequestStatus::Pending->value,
                'submitted_by' => $userId,
            ]);

            // Log event (renewal requested)
            BadgeEvent::create([
                'badge_id' => $badge->id,
                'created_by' => $userId,
                'event_type' => BadgeEventStatus::Resubmitted->value,
                'reason' => "Badge renewal requested (old expiry: {$oldExpiry})",
            ]);

            activity()
                ->performedOn($badge)
                ->causedBy($userId)
                ->withProperties([
                    'old_expiry' => $oldExpiry,
                    'new_expiry' => $newExpiry,
                    'request_id' => $request->id,
                ])
                ->log('Badge renewal requested');

            return [
                'badge' => $badge,
                'request' => $request,
            ];
        });
    }

    /**
     * Soft delete an employee and all related entities.
     *
     * @throws \Throwable
     */
    public function deleteEmployee(int $employeeId, int $adminId): Employee
    {
        return DB::transaction(function () use ($employeeId, $adminId) {
            $employee = Employee::with(['badges.events', 'requests'])->findOrFail($employeeId);

            // Soft delete related badge events
            foreach ($employee->badges as $badge) {
                $badge->events()->delete();
            }

            // Soft delete related badges
            $employee->badges()->delete();

            // Finally, soft delete the employee
            $employee->delete();

            // Log the deletion action
            activity()
                ->performedOn($employee)
                ->causedBy($adminId)
                ->withProperties(['employee_id' => $employeeId])
                ->log('Employee soft deleted by admin');

            return $employee;
        });
    }

    /**
     * Admin directly updates employee info (no request/approval needed)
     */
    public function adminUpdateEmployee(int $employeeId, array $data, int $adminId): Employee
    {
        return DB::transaction(function () use ($employeeId, $data, $adminId) {
            $employee = Employee::findOrFail($employeeId);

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

            activity()
                ->performedOn($employee)
                ->causedBy($adminId)
                ->withProperties(['updated_fields' => array_keys($data)])
                ->log('Employee details were directly updated by admin.');

            return $employee->refresh();
        });
    }

    /**
     * Request to update an employee's info (requires approval)
     *
     * @return \App\Models\Request
     */
    public function requestEmployeeUpdate(int $employeeId, array $data, int $userId)
    {
        $employee = Employee::findOrFail($employeeId);

        // Prevent duplicate pending requests for same employee
        $existingRequest = Request::where('target_type', Employee::class)
            ->where('target_id', $employeeId)
            ->where('status', RequestStatus::Pending->value)
            ->first();

        if ($existingRequest) {
            throw ValidationException::withMessages([
                'request' => 'There is already a pending request for this employee.',
            ]);
        }

        // Create the request with proposed changes
        return Request::create([
            'request_type_id' => RequestType::EditEmployee->id(),
            'target_type' => Employee::class,
            'target_id' => $employee->id,
            'data' => json_encode($data), // proposed changes
            'status' => RequestStatus::Pending->value,
            'submitted_by' => $userId,
        ]);
    }

    /**
     * Immediately mark a badge as lost
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function markBadgeLost(Badge $badge, int $adminId, ?string $reason = null): Badge
    {
        if (! in_array($badge->status, [BadgeStatus::Active->value, BadgeStatus::Expired->value])) {
            throw ValidationException::withMessages([
                'badge' => 'Only active or expired badges can be marked as lost.',
            ]);
        }

        return DB::transaction(function () use ($badge, $adminId, $reason) {

            $badge->update([
                'status' => BadgeStatus::Lost->value,
            ]);

            // Log the lost event
            BadgeEvent::create([
                'badge_id' => $badge->id,
                'created_by' => $adminId,
                'event_type' => BadgeEventStatus::Lost->value,
                'reason' => $reason ?? 'Badge marked as lost immediately',
            ]);

            activity()
                ->performedOn($badge)
                ->causedBy($adminId)
                ->withProperties(['reason' => $reason])
                ->log('Badge marked as lost immediately');

            return $badge;
        });
    }

    /**
     * Request a new badge for an employee after their previous badge was lost.
     *
     * @param  int  $userId  // The user who requests the new badge
     * @param  array  $badgeData  ['issue_date' => ..., 'expiry_date' => ...]
     * @return array ['badge' => Badge, 'request' => Request]
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function requestNewBadgeAfterLoss(Employee $employee, int $userId, array $badgeData): array
    {
        // Check if employee already has any badge that is not lost or revoked
        $existingBadge = $employee->badges()
            ->whereIn('status', [
                BadgeStatus::Pending->value,
                BadgeStatus::Active->value,
                BadgeStatus::Expired->value,
            ])
            ->first();

        if ($existingBadge) {
            throw ValidationException::withMessages([
                'badge' => 'Cannot issue a new badge because the employee already has a valid or pending badge.',
            ]);
        }

        return DB::transaction(function () use ($employee, $userId, $badgeData) {

            // Step 1: Create the new badge in pending status
            $badge = Badge::create([
                'employee_id' => $employee->id,
                'data_entry_point_id' => $employee->company->data_entry_point_id ?? null,
                'created_by' => $userId,
                'badge_number' => $this->generateBadgeNumber($employee),
                'qr_code' => Str::uuid(),
                'employee_snapshot' => json_encode($employee->toArray()),
                'issue_date' => $badgeData['issue_date'],
                'expiry_date' => $badgeData['expiry_date'],
                'status' => BadgeStatus::Pending->value, // Pending until approved
                'current_workplace' => $employee->company->name_en ?? null,
            ]);

            // Step 2: Create a request for badge issuance
            $request = Request::create([
                'request_type_id' => RequestType::NewBadge->id(),
                'target_type' => Badge::class,
                'target_id' => $badge->id,
                'data' => json_encode($badgeData),
                'status' => RequestStatus::Pending->value,
                'submitted_by' => $userId,
            ]);

            // Step 3: Log badge event
            BadgeEvent::create([
                'badge_id' => $badge->id,
                'created_by' => $userId,
                'event_type' => BadgeEventStatus::Issued->value,
                'reason' => 'New badge requested after previous badge lost',
            ]);

            activity()
                ->performedOn($badge)
                ->causedBy($userId)
                ->withProperties(['employee_id' => $employee->id, 'request_id' => $request->id])
                ->log('New badge requested for employee after lost badge');

            return ['badge' => $badge, 'request' => $request];
        });
    }

    private function generateBadgeNumber(): string
    {
        $year = date('y'); // last two digits of the year.
        $prefix = 'E'; // E for Employee

        // Get the latest badge created this year
        $lastBadge = Employee::where('badge_number', 'like', "{$prefix}{$year}-%")
            ->orderByDesc('id')
            ->first();

        // Extract and increment the numeric part
        if ($lastBadge) {
            // Get the part after "EYY-" and remove any random suffix
            preg_match("/{$prefix}\d{2}-(\d{6})/", $lastBadge->badge_number, $matches);
            $lastNumber = isset($matches[1]) ? (int) $matches[1] : 0;
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        // Always 6 digits
        $number = str_pad($nextNumber, 6, '0', STR_PAD_LEFT);

        // Add 2 random digits at the end for slight unpredictability
        $random = rand(10, 99);

        // Final format: E25-00012358
        return "{$prefix}{$year}-{$number}";
    }
}
