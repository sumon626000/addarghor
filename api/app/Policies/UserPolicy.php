<?php

namespace App\Policies;

use App\Enums\StaffPermission;
use App\Enums\StaffRole;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermissionTo(StaffPermission::ManageMembers) || $actor->hasRole(StaffRole::Moderator);
    }

    public function view(User $actor, User $target): bool
    {
        return $this->viewAny($actor) && $target->hasRole(StaffRole::Member);
    }

    public function create(User $actor): bool
    {
        return $actor->hasPermissionTo(StaffPermission::ManageMembers);
    }

    public function update(User $actor, User $target): bool
    {
        return $this->create($actor) && $this->view($actor, $target);
    }

    public function viewFullPhone(User $actor, User $target): bool
    {
        return $this->update($actor, $target);
    }

    public function exportMembers(User $actor): bool
    {
        return $actor->hasRole(StaffRole::SuperAdmin)
            && $actor->hasPermissionTo(StaffPermission::ExportData);
    }

    public function assignRole(User $actor, User $target): bool
    {
        return $actor->hasPermissionTo(StaffPermission::ManageStaff)
            && $actor->isNot($target);
    }

    public function delete(User $actor, User $target): bool
    {
        return false;
    }

    public function restore(User $actor, User $target): bool
    {
        return false;
    }

    public function forceDelete(User $actor, User $target): bool
    {
        return false;
    }
}
