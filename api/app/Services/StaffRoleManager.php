<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class StaffRoleManager
{
    public function assign(User $actor, User $target, Role $role): void
    {
        Gate::forUser($actor)->authorize('assignRole', $target);

        $previousRole = $target->role?->name;
        if ($previousRole === $role->name) {
            return;
        }

        $target->role()->associate($role);
        $target->save();

        app(AuditLogger::class)->record(
            'staff.role_changed',
            $target,
            before: ['role' => $previousRole],
            after: ['role' => $role->name],
            actor: $actor,
        );
    }
}
