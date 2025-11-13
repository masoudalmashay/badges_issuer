<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RequestTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $requestTypes = [
            [
                'name' => 'new_company',
                'description' => 'Request to add a new company',
            ],
            [
                'name' => 'edit_company',
                'description' => 'Request to edit existing company details',
            ],
            [
                'name' => 'renew_contract',
                'description' => 'Request to renew a company contract',
            ],
            [
                'name' => 'new_badge',
                'description' => 'Request to issue a new badge for an employee',
            ],
            [
                'name' => 'edit_badge',
                'description' => 'Request to update employee badge details',
            ],
        ];

        foreach ($requestTypes as $type) {
            DB::table('request_types')->updateOrInsert(
                ['name' => $type['name']], // unique column to check
                [
                    'description' => $type['description'],
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}
