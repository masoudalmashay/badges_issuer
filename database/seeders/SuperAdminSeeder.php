<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::create([
            'name' => 'المشرف العام',
            'email' => 'superadmin',
            'password' => 'am@n2025',
        ])->assignRole(UserRole::SUPER_ADMIN->value);
    }
}
