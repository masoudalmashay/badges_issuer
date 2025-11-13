<?php

namespace Database\Factories;

use App\Models\DataEntryPoint;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DataEntryPoint>
 */
class DataEntryPointFactory extends Factory
{
    protected $model = DataEntryPoint::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->company.' Entry Point',
            'location_description' => $this->faker->address,
            'point_code' => $this->faker->unique()->numberBetween(1, 9999),
        ];
    }
}
