<?php

namespace App\Policies;

use App\Enums\StaffPermission;
use App\Models\LibraryBook;
use App\Models\User;

class LibraryBookPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(StaffPermission::ManageContent);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, LibraryBook $book): bool
    {
        return $this->viewAny($user);
    }
}
