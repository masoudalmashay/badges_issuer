<?php

namespace Database\Seeders;

use App\Models\DataEntryPoint;
use Illuminate\Database\Seeder;

class DataEntryPointSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DataEntryPoint::create([
            'name' => 'نقطة بنغازي',
            'location_description' => 'بنغازي طابالينوا',
            'point_code' => 1,
        ]);
        DataEntryPoint::create([
            'name' => 'نقطة راس لانوف',
            'location_description' => 'راس لانوف',
            'point_code' => 2,
        ]);

        DataEntryPoint::create([
            'name' => 'نقطة طبرق',
            'location_description' => 'طبرق',
            'point_code' => 3,
        ]);
        DataEntryPoint::create([
            'name' => 'نقطة الواحات',
            'location_description' => 'الواحات',
            'point_code' => 4,
        ]);

        DataEntryPoint::create([
            'name' => 'نقطة زويتينة',
            'location_description' => 'زويتينة',
            'point_code' => 5,
        ]);
        DataEntryPoint::create([
            'name' => 'نقطة البريقة',
            'location_description' => 'البريقة',
            'point_code' => 6,
        ]);
    }
}
