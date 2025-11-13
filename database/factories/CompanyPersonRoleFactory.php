<?php

namespace Database\Factories;

use App\Enums\Company\CompanyPersonRole as ECompanyPersonRole;
use App\Enums\Company\CompanyPersonRoleStatus;
use App\Models\CompanyPerson;
use App\Models\CompanyPersonRole;
use Illuminate\Database\Eloquent\Factories\Factory;

class CompanyPersonRoleFactory extends Factory
{
    protected $model = CompanyPersonRole::class;

    public function definition()
    {
        return [
            'company_person_id' => CompanyPerson::factory(),
            'role' => $this->faker->randomElement([
                ECompanyPersonRole::Manager->value,
                ECompanyPersonRole::Agent->value,
            ]),
            'status' => CompanyPersonRoleStatus::Pending->value, // keep Pending for testing; migration default is active
        ];
    }
}
