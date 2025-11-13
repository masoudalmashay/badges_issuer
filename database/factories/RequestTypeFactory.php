<?php

namespace Database\Factories;

use App\Models\RequestType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\RequestType>
 */
class RequestTypeFactory extends Factory
{
    protected $model = RequestType::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->randomElement([
                'new_company',
                'edit_company',
                'replace_manager',
                'replace_agent',
                'renew_contract',
                'new_employee',
                'edit_employee',
                'new_badge',
                'renew_badge',
            ]),
            'description' => $this->faker->sentence(),
        ];
    }
}
