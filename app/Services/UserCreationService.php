<?php

namespace App\Services\User;

use App\Enums\PermissionEnum;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserCreationService
{
    public function create(array $data): User
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'status' => $data['status'] ?? 'active',
            'data_entry_point_id' => $data['data_entry_point_id'] ?? null,
        ]);

        // Assign role
        if (! empty($data['role'])) {
            $role = Role::firstOrCreate(['name' => $data['role'] instanceof UserRole ? $data['role']->value : $data['role']]);
            $user->assignRole($role);

            // Handle permissions based on role
            $this->assignPermissionsByRole($user, $role->name);
        }

        return $user;
    }

    /**
     * Assign permissions to the user based on their role.
     */
    protected function assignPermissionsByRole(User $user, string $roleName): void
    {
        switch ($roleName) {
            case 'super_admin':
                // Give super admin *all* permissions
                foreach (PermissionEnum::cases() as $permission) {
                    $user->givePermissionTo($permission->value);
                }
                break;

            case 'admin':
                $user->givePermissionTo([
                    PermissionEnum::VIEW_USERS->value,
                    PermissionEnum::CREATE_USERS->value,
                    PermissionEnum::EDIT_USERS->value,
                    PermissionEnum::DELETE_USERS->value,
                    PermissionEnum::VIEW_REPORTS->value,
                ]);
                break;

            case 'data_entry':
                $user->givePermissionTo([
                    PermissionEnum::CREATE_REQUEST->value,
                    PermissionEnum::EDIT_DIRECTLY->value,
                ]);
                break;

            case 'viewer':
                $user->givePermissionTo([
                    PermissionEnum::VIEW_REPORTS->value,
                ]);
                break;
        }
    }

    public function revokePermissions(User $user, array $permissions): void
    {
        $values = collect($permissions)
            ->map(fn ($p) => $p instanceof PermissionEnum ? $p->value : $p)
            ->toArray();

        $user->revokePermissionTo($values);
    }

    public function delete(User $user): bool
    {
        return DB::transaction(function () use ($user) {
            return $user->delete();
        });
    }
}
