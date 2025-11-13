<?php

use App\Enums\Badge\BadgeStatus as BadgeBadgeStatus;
use App\Enums\Employee\EmployeeStatus;
use App\Enums\Request\RequestStatus;
use App\Enums\Request\RequestType as RequestRequestType;
use App\Models\Company;
use App\Models\DataEntryPoint;
use App\Models\Employee;
use App\Models\Nationality;
use App\Models\Request;
use App\Models\User;
use App\Services\Employee\EmployeeApprovalService;
use App\Services\Employee\EmployeeService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('can create, reject, update and approve a rejected employee', function () {
    // Seed Request Types
    \App\Models\RequestType::factory()->create([
        'id' => 3,
        'name' => 'new_employee',
        'description' => 'Replace existing company agent',
    ]);

    \App\Models\RequestType::factory()->create([
        'id' => 4,
        'name' => 'edit_employee',
        'description' => 'Replace existing company agent',
    ]);

    $user = User::factory()->create();

    $admin = User::factory()->create();
    $this->actingAs($admin);
    $nationality = Nationality::factory()->create();
    $entryPoint = DataEntryPoint::factory()->create();

    // Create active company
    $company = Company::factory()->create([
        'status' => \App\Enums\Company\CompanyStatus::Active->value,
        'nationality_id' => $nationality->id,
        'data_entry_point_id' => $entryPoint->id,
        'created_by' => $user->id,
        'force_inactive' => false,
    ]);

    $employeeService = app(EmployeeService::class);
    $approvalEmployeeService = app(EmployeeApprovalService::class);

    $employeeData = [

        'employee' => [
            'company_id' => $company->id,
            // Identity
            'name' => 'John Doe',
            'birth_date' => '1990-01-01',
            'birth_place' => 'Tripoli',
            'nationality_id' => $nationality->id,

            // Personal details
            'marital_status' => 'single',
            'religion' => 'islam',
            'job_title' => 'Engineer',
            'education_level' => 'bachelor',

            // Passport
            'passport_number' => 'A123456',
            'passport_issue_date' => '2020-01-01',
            'passport_expiry_date' => '2030-01-01',
            'passport_issue_place' => 'Tripoli',

            // Addresses & phones
            'foreign_address' => '123 Example St, Dubai',
            'foreign_phone' => '+971501234567',
            'local_address' => 'Tripoli Downtown',
            'local_phone' => '0912345678',

            // Visa
            'entry_date' => '2024-01-01',
            'visa_number' => 'V123456',
            'visa_type' => 'Work',
            'visa_issue_place' => 'Tripoli',
            'visa_expiry_date' => '2026-01-01',

            // Media
            'photo' => 'photos/john.jpg',

            // System
            'status' => EmployeeStatus::Pending->value,
        ],
        'badge' => [
            'issue_date' => now()->toDateString(),
            'expiry_date' => now()->addYear()->toDateString(),
        ],
    ];

    $employee = $employeeService->createEmployee($employeeData, $user->id);

    expect($employee)->toBeInstanceOf(Employee::class);
    expect($employee->status)->toBe(EmployeeStatus::Pending);

    $request = Request::where('target_id', $employee->id)
        ->where('target_type', Employee::class)
        ->where('request_type_id', RequestRequestType::NewEmployee->id())
        ->first();

    expect($request)->toBeInstanceOf(Request::class);
    expect($request->status)->toBe(RequestStatus::Pending);

    $results = $approvalEmployeeService->reject([$request->id], $admin->id, 'Missing documents');

    expect($results[$request->id]['message'])->toBe('Rejected successfully');

    $employee->refresh();
    expect($employee->status)->toBe(EmployeeStatus::Inactive);

    $updateData = [

        'employee' => [
            'company_id' => $company->id,
            // Identity
            'name' => 'John Doe Updated',
            'birth_date' => '1990-01-01',
            'birth_place' => 'Tripoli',
            'nationality_id' => $nationality->id,

            // Personal details
            'marital_status' => 'single',
            'religion' => 'islam',
            'job_title' => 'Engineer',
            'education_level' => 'bachelor',

            // Passport
            'passport_number' => 'A123456',
            'passport_issue_date' => '2020-01-01',
            'passport_expiry_date' => '2030-01-01',
            'passport_issue_place' => 'Tripoli',

            // Addresses & phones
            'foreign_address' => '123 Example St, Dubai',
            'foreign_phone' => '+971501234567',
            'local_address' => 'Tripoli Downtown',
            'local_phone' => '0912345678',

            // Visa
            'entry_date' => '2024-01-01',
            'visa_number' => 'V123456',
            'visa_type' => 'Work',
            'visa_issue_place' => 'Tripoli',
            'visa_expiry_date' => '2026-01-01',

            // Media
            'photo' => 'photos/john.jpg',

            // System
            'status' => EmployeeStatus::Pending->value,
        ],
        'badge' => [
            'issue_date' => now()->toDateString(),
            'expiry_date' => now()->addYear()->toDateString(),
        ],
    ];

    $result = $employeeService->updateRejectedEmployee($employee->id, $updateData, $user->id, $admin->id);

    expect($result['employee'])->toBeInstanceOf(Employee::class);
    expect($result['employee']->status)->toBe(EmployeeStatus::Pending);
    expect($result['badge']->status)->toBe(BadgeBadgeStatus::Pending);
    expect($result['request'])->toBeInstanceOf(Request::class);

    $approveResults = $approvalEmployeeService->approve([$result['request']->id], $admin->id);

    expect($approveResults[$result['request']->id]['success'])->toBeTrue();

    $employee->refresh();
    // dd($employee->status->value);
    expect($employee->status)->toBe(EmployeeStatus::Active);
});
