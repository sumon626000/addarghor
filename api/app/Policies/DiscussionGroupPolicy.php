<?php

namespace App\Policies;

use App\Enums\StaffPermission;
use App\Models\DiscussionGroup;
use App\Models\User;

class DiscussionGroupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(StaffPermission::ManageGroups) || $user->hasPermissionTo(StaffPermission::ModerateMessages);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(StaffPermission::ManageGroups);
    }

    public function update(User $user, DiscussionGroup $group): bool
    {
        return $this->create($user);
    }
}
