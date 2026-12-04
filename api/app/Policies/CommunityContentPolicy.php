<?php

namespace App\Policies;

use App\Enums\StaffPermission;
use App\Models\CommunityContent;
use App\Models\User;

class CommunityContentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(StaffPermission::ManageContent);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, CommunityContent $record): bool
    {
        return $this->viewAny($user);
    }
}
