<?php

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
use App\Models\Contract;
use App\Models\DataEntryPoint;
use App\Models\Nationality;
use App\Models\Request;
use App\Models\User;
use App\Services\Company\CompanyApprovalService;
use App\Services\Company\CompanyPersonService;
use App\Services\Company\CompanyService;
use App\Services\Company\ContractService;
use App\Services\RequestService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;

uses(RefreshDatabase::class);

it('can create a new data entry point', function () {
    $dataEntryPoint = DataEntryPoint::create([
        'name' => 'Test Entry Point',
        'point_code' => 1,
    ]);

    expect($dataEntryPoint)->toBeInstanceOf(DataEntryPoint::class)
        ->and($dataEntryPoint->name)->toBe('Test Entry Point')
        ->and($dataEntryPoint->point_code)->toBe(1);

    // Assert it exists in the database
    $this->assertDatabaseHas('data_entry_points', [
        'name' => 'Test Entry Point',
        'point_code' => 1,
    ]);
});

it('creates a company only', function () {
    $user = User::factory()->create();

    $nationality = Nationality::create([
        'name' => 'Libya',
    ]);
    $dataEntryPoint = DataEntryPoint::create([
        'name' => 'Test Entry Point',
        'point_code' => 1,
    ]);

    $data = [
        'registration_number' => '123456',
        'name_en' => 'Test Company',
        'name_ar' => 'شركة اختبار',
        'nationality_id' => $nationality->id,
        'data_entry_point_id' => $dataEntryPoint->id,
        'previous_data_entry_point_id' => null,
        'status' => CompanyStatus::Pending->value,
        'created_by' => $user->id,
    ];

    $company = Company::create($data);

    expect($company)->toBeInstanceOf(Company::class)
        ->and($company->name_en)->toBe('Test Company')
        ->and($company->status)->toBe(CompanyStatus::Pending)
        ->and(Company::count())->toBe(1);
});

it('creates a new company with manager, agent, contract and request', function () {
    // Arrange
    $user = User::factory()->create();

    $requestType = \App\Models\RequestType::create([
        'name' => RequestType::NewCompany->value,
        'description' => 'Request for creating a new company',
    ]);

    // ✅ Mock dependencies (using Mockery directly)
    $requestService = Mockery::mock(RequestService::class);
    $companyPersonService = Mockery::mock(CompanyPersonService::class);
    $contractService = Mockery::mock(ContractService::class);

    // Define fake returns
    $fakeManager = (object) ['id' => 1, 'name' => 'Manager'];
    $fakeAgent = (object) ['id' => 2, 'name' => 'Agent'];
    $fakeRequest = \App\Models\Request::create([
        'request_type_id' => $requestType->id,
        'target_type' => Company::class,
        'target_id' => 1,
        'data' => json_encode([]),
        'status' => \App\Enums\Request\RequestStatus::Pending->value,
        'submitted_by' => $user->id,
    ]);
    $fakeContract = new \App\Models\Contract([
        'id' => 1,
        'company_id' => 1,
        'created_by' => $user->id,
        'start_date' => Carbon::today()->toDateString(),
        'end_date' => Carbon::today()->addYear()->toDateString(),
    ]);

    // Expectations
    $companyPersonService
        ->shouldReceive('updateOrCreatePersonWithRoles')
        ->twice()
        ->andReturn($fakeManager, $fakeAgent);

    $contractService
        ->shouldReceive('createContract')
        ->once()
        ->andReturn($fakeContract);

    $requestService
        ->shouldReceive('createRequest')
        ->once()
        ->andReturn($fakeRequest);

    // Instantiate service
    $service = new CompanyService(
        $requestService,
        $companyPersonService,
        $contractService
    );

    $dataEntryPoint = DataEntryPoint::create([
        'name' => 'Test Entry Point',
        'point_code' => 1,
    ]);

    $nationality = Nationality::create([
        'name' => 'Libya',
    ]);

    // Test data
    $data = [
        'registration_number' => '123456',
        'name_en' => 'Test Company',
        'name_ar' => 'شركة اختبار',
        'nationality_id' => $nationality->id,
        'data_entry_point_id' => $dataEntryPoint->id,
        'previous_data_entry_point_id' => $dataEntryPoint->id,
        'manager' => [
            'name' => 'John Doe',
            'passport_number' => 'M12345',
            'nationality_id' => $nationality->id,
        ],
        'agent' => [
            'name' => 'Jane Smith',
            'passport_number' => 'A67890',
            'nationality_id' => $nationality->id,
        ],
        'contract' => [
            'start_date' => Carbon::today()->toDateString(),
            'end_date' => Carbon::today()->addYear()->toDateString(),
        ],
    ];

    // Act
    $result = $service->createCompany($data, $user->id);

    // Assert
    expect($result)
        ->toBeArray()
        ->and($result['company'])->toBeInstanceOf(Company::class)
        ->and($result['manager']->id)->toBe(1)
        ->and($result['agent']->id)->toBe(2)
        ->and($result['request']->id)->toBe($fakeRequest->id);

    expect(Company::count())->toBe(1);
    $company = Company::first();

    expect($company->name_en)->toBe('Test Company')
        ->and($company->status)->toBe(CompanyStatus::Pending)
        ->and($company->registration_number)->toBe('123456');
})
    ->afterEach(function () {
        Mockery::close();
    });

it('approves a pending manager role', function () {
    $admin = User::factory()->create();
    $company = Company::factory()->create();
    $person = CompanyPerson::factory()->create(['company_id' => $company->id, 'status' => CompanyPersonStatus::Pending->value]);
    $role = CompanyPersonRole::factory()->create(['company_person_id' => $person->id, 'role' => ECompanyPersonRole::Manager->value, 'status' => CompanyPersonRoleStatus::Pending->value]);
    $request = Request::factory()->create(['target_id' => $company->id, 'status' => RequestStatus::Pending->value, 'submitted_by' => $admin->id, 'target_type' => CompanyPerson::class]);

    $service = app(CompanyApprovalService::class);
    $approvedPerson = $service->approvePendingRole($person->id, $admin->id, ECompanyPersonRole::Manager);

    $approvedPerson->refresh();
    $role->refresh();
    $request->refresh();

    expect($approvedPerson->status)->toBe(CompanyPersonStatus::Active)
        ->and($role->status)->toBe(CompanyPersonRoleStatus::Active)
        ->and($request->status)->toBe(RequestStatus::Approved);
});

it('approves a pending company', function () {
    $admin = User::factory()->create();

    // Create a pending company with a pending request
    $company = Company::factory()->create([
        'status' => CompanyStatus::Pending->value,
    ]);

    // Create company people with pending status
    $person1 = CompanyPerson::factory()->create([
        'company_id' => $company->id,
        'status' => CompanyPersonStatus::Pending->value,
    ]);

    $person2 = CompanyPerson::factory()->create([
        'company_id' => $company->id,
        'status' => CompanyPersonStatus::Pending->value,
    ]);

    // Create roles for people
    $role1 = CompanyPersonRole::factory()->create([
        'company_person_id' => $person1->id,
        'role' => ECompanyPersonRole::Manager->value,
        'status' => CompanyPersonRoleStatus::Pending->value,
    ]);

    $role2 = CompanyPersonRole::factory()->create([
        'company_person_id' => $person2->id,
        'role' => ECompanyPersonRole::Agent->value,
        'status' => CompanyPersonRoleStatus::Pending->value,
    ]);

    // Create a pending contract
    $contract = Contract::factory()->create([
        'company_id' => $company->id,
        'status' => ContractStatus::Pending->value,
    ]);

    // Create the request for this company
    $request = Request::factory()->create([
        'target_type' => Company::class,
        'target_id' => $company->id,
        'status' => RequestStatus::Pending->value,
        'submitted_by' => $admin->id,
    ]);

    $service = app(CompanyApprovalService::class);
    $service->approveCompany($request, $admin->id);

    // Refresh all models
    $company->refresh();
    $person1->refresh();
    $person2->refresh();
    $role1->refresh();
    $role2->refresh();
    $contract->refresh();
    $request->refresh();

    // Assertions
    expect($company->status)->toBe(CompanyStatus::Active)
        ->and($person1->status)->toBe(CompanyPersonStatus::Active)
        ->and($person2->status)->toBe(CompanyPersonStatus::Active)
        ->and($role1->status)->toBe(CompanyPersonRoleStatus::Active)
        ->and($role2->status)->toBe(CompanyPersonRoleStatus::Active)
        ->and($contract->status)->toBe(ContractStatus::Active)
        ->and($request->status)->toBe(RequestStatus::Approved);
});

it('rejects a pending company', function () {
    $admin = User::factory()->create();

    // Create a pending company
    $company = Company::factory()->create([
        'status' => CompanyStatus::Pending->value,
    ]);

    // Create company people
    $person1 = CompanyPerson::factory()->create([
        'company_id' => $company->id,
        'status' => CompanyPersonStatus::Pending->value,
    ]);

    $person2 = CompanyPerson::factory()->create([
        'company_id' => $company->id,
        'status' => CompanyPersonStatus::Pending->value,
    ]);

    // Create roles
    $role1 = CompanyPersonRole::factory()->create([
        'company_person_id' => $person1->id,
        'role' => ECompanyPersonRole::Manager->value,
        'status' => CompanyPersonRoleStatus::Pending->value,
    ]);

    $role2 = CompanyPersonRole::factory()->create([
        'company_person_id' => $person2->id,
        'role' => ECompanyPersonRole::Agent->value,
        'status' => CompanyPersonRoleStatus::Pending->value,
    ]);

    // Create a pending contract
    $contract = Contract::factory()->create([
        'company_id' => $company->id,
        'status' => ContractStatus::Pending->value,
    ]);

    // Create the request
    $request = Request::factory()->create([
        'target_type' => Company::class,
        'target_id' => $company->id,
        'status' => RequestStatus::Pending->value,
        'submitted_by' => $admin->id,
    ]);

    $service = app(CompanyApprovalService::class);
    $service->rejectCompany($request, $admin->id, 'Documents are invalid');

    // Refresh all models
    $company->refresh();
    $person1->refresh();
    $person2->refresh();
    $role1->refresh();
    $role2->refresh();
    $contract->refresh();
    $request->refresh();

    // Assertions
    expect($company->status)->toBe(CompanyStatus::Rejected)
        ->and($person1->status)->toBe(CompanyPersonStatus::Inactive)
        ->and($person2->status)->toBe(CompanyPersonStatus::Inactive)
        ->and($role1->status)->toBe(CompanyPersonRoleStatus::Inactive)
        ->and($role2->status)->toBe(CompanyPersonRoleStatus::Inactive)
        ->and($contract->status)->toBe(ContractStatus::Rejected)
        ->and($request->status)->toBe(RequestStatus::Rejected)
        ->and($request->reason)->toBe('Documents are invalid');
});

it('rolls back all changes if an exception occurs during company creation', function () {
    // Arrange
    $user = \App\Models\User::factory()->create();
    $nationality = \App\Models\Nationality::factory()->create();
    $entryPoint = \App\Models\DataEntryPoint::factory()->create();

    $data = [
        'registration_number' => 'TX-999',
        'name_en' => 'Rollback Test Company',
        'name_ar' => 'شركة اختبار التراجع',
        'nationality_id' => $nationality->id,
        'data_entry_point_id' => $entryPoint->id,
        'previous_data_entry_point_id' => $entryPoint->id,
        'manager' => [
            'nationality_id' => $nationality->id,
            'name' => 'John Manager',
            'passport_number' => 'MGR123',
        ],
        'agent' => [
            'nationality_id' => $nationality->id,
            'name' => 'Alex Agent',
            'passport_number' => 'AGT123',
        ],
        'contract' => [
            'start_date' => now()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
        ],
    ];

    // Partial mock the ContractService to throw exception
    $this->partialMock(\App\Services\Company\ContractService::class, function ($mock) {
        $mock->shouldReceive('createContract')
            ->once()
            ->andThrow(new \Exception('Simulated failure during contract creation'));
    });

    // Act & Assert
    $service = app(\App\Services\Company\CompanyService::class);

    expect(fn () => $service->createCompany($data, $user->id))
        ->toThrow(\Exception::class, 'Simulated failure during contract creation');

    // Assert rollback — nothing persisted
    expect(\App\Models\Company::count())->toBe(0)
        ->and(\App\Models\CompanyPerson::count())->toBe(0)
        ->and(\App\Models\CompanyPersonRole::count())->toBe(0)
        ->and(\App\Models\Contract::count())->toBe(0)
        ->and(\App\Models\Request::count())->toBe(0);
});

it('creates, rejects, updates, and approves a company successfully', function () {
    // Arrange: Create request types, users, nationality, and entry point
    \App\Models\RequestType::factory()->create([
        'id' => 1,
        'name' => 'new_company',
        'description' => 'Request for creating a new company',
    ]);
    \App\Models\RequestType::factory()->create([
        'id' => 2,
        'name' => 'edit_company',
        'description' => 'Request for editing a company',
    ]);

    $user = \App\Models\User::factory()->create();
    $this->actingAs($user);

    $admin = \App\Models\User::factory()->create();
    $nationality = \App\Models\Nationality::factory()->create();
    $entryPoint = \App\Models\DataEntryPoint::factory()->create();

    $companyService = app(\App\Services\Company\CompanyService::class);
    $approvalService = app(\App\Services\Company\CompanyApprovalService::class);

    $createData = [
        'registration_number' => 'TX-100',
        'name_en' => 'Full Lifecycle Co',
        'name_ar' => 'شركة الدورة الكاملة',
        'nationality_id' => $nationality->id,
        'data_entry_point_id' => $entryPoint->id,
        'previous_data_entry_point_id' => $entryPoint->id,
        'branches' => 'Tripoli',
        'projects' => 'Oil Exploration',
        'address' => 'Tripoli, Libya',
        'price' => 10000,
        'manager' => [
            'nationality_id' => $nationality->id,
            'name' => 'John Manager',
            'passport_number' => 'MGR001',
        ],
        'agent' => [
            'nationality_id' => $nationality->id,
            'name' => 'Alex Agent',
            'passport_number' => 'AGT001',
        ],
        'contract' => [
            'start_date' => now()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
        ],
    ];

    // Step 1️⃣ Create company
    $created = $companyService->createCompany($createData, $user->id);
    $company = $created['company'];

    expect($company)->not->toBeNull()
        ->and($company->status)->toBe(\App\Enums\Company\CompanyStatus::Pending);

    // Step 2️⃣ Reject the company using the approval service
    $pendingRequest = $created['request'];
    $approvalService->rejectCompany($pendingRequest, $admin->id, 'Initial rejection for testing');
    $company->refresh();
    $pendingRequest->refresh();

    expect($company->status)->toBe(\App\Enums\Company\CompanyStatus::Rejected)
        ->and($pendingRequest->status)->toBe(\App\Enums\Request\RequestStatus::Rejected);

    // Step 3️⃣ Update rejected company
    $updateData = [
        'registration_number' => 'TX-200',
        'name_en' => 'Updated Lifecycle Co',
        'name_ar' => 'شركة التحديث الكاملة',
        'nationality_id' => $nationality->id,
        'data_entry_point_id' => $entryPoint->id,
        'previous_data_entry_point_id' => $entryPoint->id,
        'branches' => 'Benghazi',
        'projects' => 'Gas Refinery',
        'address' => 'Benghazi, Libya',
        'price' => 15000,
        'manager' => [
            'nationality_id' => $nationality->id,
            'name' => 'Updated Manager',
            'passport_number' => 'MGR002',
        ],
        'agent' => [
            'nationality_id' => $nationality->id,
            'name' => 'Updated Agent',
            'passport_number' => 'AGT002',
        ],
        'contract' => [
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(6)->toDateString(),
        ],
    ];

    $companyService->updateRejectedCompany($company->id, $updateData, $user->id);
    $company->refresh();

    // Fetch the newly created edit request
    $editRequest = \App\Models\Request::where('target_id', $company->id)
        ->where('request_type_id', 2) // EditCompany request type
        ->latest()
        ->first();

    expect($company->status)->toBe(\App\Enums\Company\CompanyStatus::Pending)
        ->and($company->name_en)->toBe('Updated Lifecycle Co');

    expect($editRequest)
        ->not->toBeNull()
        ->and($editRequest->status)->toBe(\App\Enums\Request\RequestStatus::Pending);

    // Step 4️⃣ Approve the update request
    $approvalService->approveCompanyUpdate($editRequest, $admin->id);
    $company->refresh();
    $editRequest->refresh();

    expect($editRequest->status)->toBe(\App\Enums\Request\RequestStatus::Approved)
        ->and($company->name_en)->toBe('Updated Lifecycle Co')
        ->and($company->status)->toBe(\App\Enums\Company\CompanyStatus::Pending);

    // Step 5️⃣ Verify audit logs exist
    expect(\Spatie\Activitylog\Models\Activity::count())->toBeGreaterThan(0);
});

it('adds, rejects, resubmits, and approves an agent successfully', function () {
    // Arrange: setup request types and related data
    $requestType = \App\Models\RequestType::factory()->create([
        'id' => 3,
        'name' => 'replace_agent',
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
    ]);

    $personService = app(CompanyService::class);
    $approvalCompanyService = app(CompanyApprovalService::class);

    $agentData = [
        'company_id' => $company->id,
        'nationality_id' => $nationality->id,
        'name' => 'John Agent',
        'passport_number' => 'AGT001',
    ];

    $created = $personService->addPendingAgent($agentData, $user->id);
    $person = $created['person'];
    $request = $created['request'];
    $roles = CompanyPersonRole::where('company_person_id', $person->id)->get();
    $person->load('roles');
    expect($roles)
        ->not->toBeNull()
        ->and($roles->count())->toBe(1)
        ->and($roles->first()->role)->toBe(ECompanyPersonRole::Agent)
        ->and($roles->first()->status)->toBe(CompanyPersonRoleStatus::Pending);

    expect($person)
        ->not->toBeNull()
        ->and($person->status)->toBe(CompanyPersonStatus::Pending)
        ->and($person->roles->first()->role)->toBe(ECompanyPersonRole::Agent)
        ->and($person->roles->first()->status)->toBe(CompanyPersonRoleStatus::Pending);

    expect($request)
        ->not->toBeNull()
        ->and($request->status)->toBe(RequestStatus::Pending);

    $rejected = $approvalCompanyService->rejectPendingRole(
        $person->id,
        $admin->id,
        ECompanyPersonRole::Agent,
        'Agent information incomplete'
    );

    $rejected->load('requests');

    expect($rejected->status)->toBe(CompanyPersonStatus::Inactive)

        ->and($rejected->requests->where('request_type_id', RequestType::ReplaceAgent->id())->first()?->reason)
        ->toBe('Agent information incomplete')
        ->and($rejected->roles->first()->status)->toBe(CompanyPersonRoleStatus::Inactive);

    $request->refresh();
    expect($request->status)->toBe(RequestStatus::Rejected);

    $updated = $personService->resubmitOrUpdateRole([
        'company_person_id' => $person->id,
        'name' => 'Updated Agent',
        'passport_number' => 'AGT002',
        'nationality_id' => $nationality->id,
    ], $user->id, ECompanyPersonRole::Agent->value);

    $resubmittedPerson = $updated['person'];
    $resubmittedRequest = $updated['request'];
    $person->refresh();
    $person = $person->fresh(['roles']);
    expect($resubmittedPerson->status)->toBe(CompanyPersonStatus::Pending)
        ->and($resubmittedPerson->roles->first()->status)->toBe(CompanyPersonRoleStatus::Pending)
        ->and($resubmittedPerson->name)->toBe('Updated Agent')
        ->and($resubmittedRequest->status)->toBe(RequestStatus::Pending);

    $approved = $approvalCompanyService->approvePendingRole(
        $resubmittedPerson->id,
        $admin->id,
        ECompanyPersonRole::Agent
    );

    $approved->refresh();

    expect($approved->status)->toBe(CompanyPersonStatus::Active)
        ->and($approved->roles->first()->status)->toBe(CompanyPersonRoleStatus::Active);

    $resubmittedRequest->refresh();
    expect($approved->requests->where('request_type_id', RequestType::ReplaceAgent->id())->first()?->status)->toBe(RequestStatus::Approved);
});
