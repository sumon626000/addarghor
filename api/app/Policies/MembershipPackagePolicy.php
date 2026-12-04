<?php

namespace App\Policies;

use App\Enums\StaffPermission;
use App\Enums\StaffRole;
use App\Models\MembershipPackage;
use App\Models\User;

class MembershipPackagePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasRole(StaffRole::SuperAdmin) && $actor->hasPermissionTo(StaffPermission::ManageSettings);
    }

    public function create(User $actor): bool
    {
        return $this->viewAny($actor);
    }

    public function update(User $actor, MembershipPackage $package): bool
    {
        return $this->viewAny($actor);
    }

    public function view(User $actor, MembershipPackage $package): bool
    {
        return $this->viewAny($actor);
    }
}
