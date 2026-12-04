<?php

namespace App\Policies;

use App\Enums\StaffPermission;
use App\Models\PrivateReport;
use App\Models\User;

class PrivateReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(StaffPermission::ModerateMessages);
    }

    public function view(User $user, PrivateReport $report): bool
    {
        return $this->viewAny($user);
    }
}
