<?php

namespace App\Services\Company;

use App\Enums\Company\CompanyPersonRoleStatus;
use App\Enums\Company\CompanyPersonStatus;
use App\Models\CompanyPerson;
use App\Models\CompanyPersonRole;
use Illuminate\Support\Facades\DB;

class CompanyPersonService
{
    /**
     * Create a new a person with roles.
     *
     * @return CompanyPerson
     *
     * @throws \Throwable
     */
    public function updateOrCreatePersonWithRoles(array $data)
    {
        return DB::transaction(function () use ($data) {
            $person = CompanyPerson::updateOrCreate(
                [
                    'company_id' => $data['company_id'],
                    'passport_number' => $data['passport_number'],
                ],
                [
                    'created_by' => $data['created_by'],
                    'nationality_id' => $data['nationality_id'],
                    'name' => $data['name'],
                    'status' => CompanyPersonStatus::Pending->value,
                ]
            );

            foreach ($data['roles'] as $role) {
                CompanyPersonRole::updateOrCreate([
                    'company_person_id' => $person->id,
                    'role' => $role,
                ], [
                    'status' => CompanyPersonRoleStatus::Pending->value,
                ]);
            }

            return $person;
        });
    }
}
