<?php

namespace Database\Factories;

use App\Enums\Company\CompanyStatus;
use App\Models\Company;
use App\Models\DataEntryPoint;
use App\Models\Nationality;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition()
    {
        return [
            'name_en' => $this->faker->company,
            'name_ar' => $this->faker->company,
            'registration_number' => $this->faker->unique()->numerify('#######'),

            // Relations
            'nationality_id' => Nationality::factory(),
            'data_entry_point_id' => DataEntryPoint::factory(),
            'previous_data_entry_point_id' => null,
            'created_by' => User::factory(),

            // Optional fields
            'branches' => $this->faker->optional()->sentence,
            'projects' => $this->faker->optional()->sentence,
            'address' => $this->faker->optional()->address,
            'price' => $this->faker->optional()->randomFloat(2, 1000, 100000),

            // Status fields
            'status' => CompanyStatus::Pending->value,
            'force_inactive' => true,
        ];
    }
}
