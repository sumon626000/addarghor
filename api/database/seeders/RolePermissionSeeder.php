<?php

namespace Database\Seeders;

use App\Enums\StaffPermission;
use App\Enums\StaffRole;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (StaffRole::cases() as $role) {
            Role::firstOrCreate(['name' => $role->value]);
        }

        foreach (StaffPermission::cases() as $permission) {
            Permission::firstOrCreate(['name' => $permission->value]);
        }

        $permissions = [
            StaffRole::Member->value => [],
            StaffRole::Moderator->value => [
                StaffPermission::AccessPanel,
                StaffPermission::ModerateMessages,
            ],
            StaffRole::Admin->value => [
                StaffPermission::AccessPanel,
                StaffPermission::ModerateMessages,
                StaffPermission::ManageMembers,
                StaffPermission::ManageGroups,
                StaffPermission::ManageContent,
                StaffPermission::ManageAdda,
                StaffPermission::ViewPayments,
                StaffPermission::ViewActionLog,
            ],
            StaffRole::SuperAdmin->value => StaffPermission::cases(),
        ];

        foreach ($permissions as $roleName => $rolePermissions) {
            $role = Role::query()->where('name', $roleName)->firstOrFail();
            $role->permissions()->sync(
                collect($rolePermissions)
                    ->map(fn (StaffPermission $permission) => Permission::query()
                        ->where('name', $permission->value)
                        ->firstOrFail()
                        ->getKey())
                    ->all(),
            );
        }
    }
}
