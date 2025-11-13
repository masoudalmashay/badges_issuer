<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class UserRolesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Role::create(['name' => UserRole::SUPER_ADMIN->value]);
        Role::create(['name' => UserRole::ADMIN->value]);
        Role::create(['name' => UserRole::ACCOUNTANT->value]);
        Role::create(['name' => UserRole::DATA_ENTRY->value]);
    }
}
