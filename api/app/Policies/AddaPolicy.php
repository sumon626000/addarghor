<?php

namespace App\Policies;

use App\Enums\StaffPermission;
use App\Models\Adda;
use App\Models\User;

class AddaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(StaffPermission::ManageAdda);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Adda $record): bool
    {
        return $this->viewAny($user);
    }
}
