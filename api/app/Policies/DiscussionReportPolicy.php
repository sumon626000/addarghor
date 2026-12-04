<?php

namespace App\Policies;

use App\Enums\StaffPermission;
use App\Models\DiscussionReport;
use App\Models\User;

class DiscussionReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(StaffPermission::ModerateMessages);
    }

    public function view(User $user, DiscussionReport $report): bool
    {
        return $this->viewAny($user);
    }
}
