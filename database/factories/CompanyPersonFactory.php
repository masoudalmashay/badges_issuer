<?php

namespace Database\Factories;

use App\Enums\Company\CompanyPersonStatus;
use App\Models\Company;
use App\Models\CompanyPerson;
use App\Models\Nationality;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CompanyPersonFactory extends Factory
{
    protected $model = CompanyPerson::class;

    public function definition()
    {
        return [
            // Relations
            'created_by' => User::factory(),
            'company_id' => Company::factory(),
            'nationality_id' => Nationality::factory(),

            // Personal Info
            'name' => $this->faker->name,
            'birth_date' => $this->faker->optional()->date(),
            'birth_place' => $this->faker->optional()->city,
            'national_id' => $this->faker->optional()->numerify('#########'),
            'passport_number' => strtoupper($this->faker->bothify('??#####')),
            'marital_status' => $this->faker->optional()->randomElement(['single', 'married', 'divorced', 'widowed']),

            // Work
            'current_workplace' => $this->faker->optional()->company,
            'start_date' => $this->faker->optional()->date(),
            'previous_workplace' => $this->faker->optional()->company,

            // Education
            'education' => $this->faker->optional()->word,
            'graduation_date' => $this->faker->optional()->date(),
            'graduation_place' => $this->faker->optional()->city,

            // Addresses and Contacts
            'residence_address' => $this->faker->optional()->address,
            'phone' => $this->faker->optional()->phoneNumber,
            'email' => $this->faker->optional()->safeEmail,

            // Status
            'status' => CompanyPersonStatus::Pending->value,
        ];
    }
}
