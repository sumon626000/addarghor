<?php

namespace App\Services\Payments;

use App\Models\PaymentOrder;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MembershipEntitlements
{
    public function grant(PaymentOrder $order): void
    {
        if ($order->user_id === null) {
            return;
        }
        $item = $order->items[0];
        $kind = $item['kind'];
        if (! in_array($kind, ['membership', 'single_adda'], true)) {
            return;
        }

        User::query()->whereKey($order->user_id)->lockForUpdate()->firstOrFail();
        $paidAt = $order->paid_at ?? now();
        $starts = $paidAt->copy();
        $ends = null;
        if ($kind === 'membership') {
            $latest = DB::table('membership_entitlements')->where('user_id', $order->user_id)
                ->where('kind', 'membership')->whereNull('revoked_at')->max('ends_at');
            if ($latest !== null && Carbon::parse($latest)->gt($paidAt)) {
                $starts = Carbon::parse($latest);
            }
            $ends = $starts->copy()->timezone('Asia/Dhaka')->addMonthsNoOverflow($item['duration_months'])->utc();
        }

        DB::table('membership_entitlements')->insert([
            'payment_order_id' => $order->id, 'user_id' => $order->user_id,
            'kind' => $kind, 'package_code' => $order->package_code,
            'starts_at' => $starts, 'ends_at' => $ends,
            'booking_total' => $kind === 'single_adda' ? 1 : $item['booking_total'],
            'booking_per_month' => $item['booking_per_month'] ?? null,
        ]);
    }

    public function current(User $user): ?object
    {
        return DB::table('membership_entitlements')->where('user_id', $user->id)
            ->where('kind', 'membership')->whereNull('revoked_at')
            ->where('starts_at', '<=', now())->where('ends_at', '>', now())
            ->latest('ends_at')->first();
    }

    public function summary(User $user): array
    {
        $active = $this->current($user);
        $passes = DB::table('membership_entitlements')->where('user_id', $user->id)
            ->where('kind', 'single_adda')->whereNull('revoked_at')->count();

        $end = $active === null ? $user->member_access_until : Carbon::parse($active->ends_at);
        $packageOrder = $active === null ? null : PaymentOrder::query()->find($active->payment_order_id);

        return [
            'member_id' => $user->id,
            'name' => $user->name,
            'nickname' => $user->nickname,
            'active' => $active !== null || $user->member_access_until?->isFuture() === true,
            'package_code' => $active?->package_code,
            'ends_at' => $end?->toISOString(),
            'days_remaining' => $end === null ? null : max(0, (int) ceil(now()->diffInSeconds($end, false) / 86400)),
            'package_name' => $packageOrder?->items[0]['name'] ?? null,
            'booking_total' => $active?->booking_total,
            'booking_per_month' => $active?->booking_per_month,
            'single_adda_passes' => $passes,
        ];
    }
}
