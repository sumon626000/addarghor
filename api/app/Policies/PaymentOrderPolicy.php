<?php

namespace App\Policies;

use App\Enums\StaffPermission;
use App\Enums\StaffRole;
use App\Models\PaymentOrder;
use App\Models\User;

class PaymentOrderPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermissionTo(StaffPermission::ViewPayments);
    }

    public function view(User $actor, PaymentOrder $order): bool
    {
        return $this->viewAny($actor);
    }

    public function reconcile(User $actor, PaymentOrder $order): bool
    {
        return $actor->hasPermissionTo(StaffPermission::ManagePayments);
    }

    public function recordRefund(User $actor, PaymentOrder $order): bool
    {
        return $actor->hasRole(StaffRole::SuperAdmin) && $actor->hasPermissionTo(StaffPermission::RefundPayments);
    }
}
