<?php

namespace Database\Factories;

use App\Models\Nationality;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Nationality>
 */
class NationalityFactory extends Factory
{
    protected $model = Nationality::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->country,
        ];
    }
}
