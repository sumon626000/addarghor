<?php

namespace App\Services;

use App\Models\Adda;
use App\Models\AddaBooking;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AddaReservations
{
    public function change(User $member, Adda $adda, bool $reserve, bool $meal = false): array
    {
        return DB::transaction(function () use ($member, $adda, $reserve, $meal): array {
            // Lock the seat inventory and the member before checking either allowance.
            $event = Adda::query()->lockForUpdate()->findOrFail($adda->id);
            $member = User::query()->lockForUpdate()->findOrFail($member->id);
            $account = app(MemberSessions::class)->account($member);
            abort_unless($account['status'] === 'active' && $account['profile_complete'], 403);
            $booking = $event->bookings()->where('user_id', $member->id)->first();
            $active = $booking !== null && $booking->cancelled_at === null;

            if ($reserve && ! $active) {
                $this->reserve($event, $member, $booking, $meal);
                app(MemberNotices::class)->record($member->id, 'booking_created', 'booking:'.Str::uuid(), $event->id);
            } elseif (! $reserve && $active) {
                abort_if($event->status !== 'open' || ! $event->cancellation_closes_at->isFuture(), 409);
                $booking->update(['cancelled_at' => now()]);
                app(MemberNotices::class)->record($member->id, 'booking_cancelled', 'booking:'.Str::uuid(), $event->id);
            }

            return ['booked' => $reserve, 'seats_left' => max(0, $event->seats - $event->bookings()->whereNull('cancelled_at')->count())];
        }, 3);
    }

    private function reserve(Adda $event, User $member, ?AddaBooking $booking, bool $meal): void
    {
        abort_if($event->status !== 'open' || ! $event->booking_closes_at->isFuture() || ! $event->starts_at->isFuture(), 409);
        abort_if($event->bookings()->whereNull('cancelled_at')->count() >= $event->seats, 409);
        if ($meal && ! $event->night_meal) {
            throw ValidationException::withMessages(['night_meal' => __('community.meal_unavailable')]);
        }
        if ($meal) {
            $purchased = DB::table('payment_orders')->where('user_id', $member->id)
                ->where('package_code', 'night-meal')->where('status', 'paid')->count();
            $reserved = AddaBooking::query()->where('user_id', $member->id)->where('night_meal', true)
                ->whereNull('cancelled_at')->count();
            if ($reserved >= $purchased) {
                throw ValidationException::withMessages(['night_meal' => __('community.meal_unavailable')]);
            }
        }

        $month = $event->starts_at->copy()->timezone('Asia/Dhaka')->format('Y-m');
        $eligible = DB::table('membership_entitlements')->where('user_id', $member->id)
            ->whereNull('revoked_at')->where('starts_at', '<=', now())
            ->where(fn ($query) => $query->where('ends_at', '>', $event->starts_at)->orWhereNull('ends_at'))
            ->orderByRaw("case when kind = 'membership' then 0 else 1 end")
            ->orderBy('ends_at')->get();
        $monthly = AddaBooking::query()->where('user_id', $member->id)->whereNull('cancelled_at')
            ->where('booking_month', $month)->whereIn('entitlement_id', DB::table('membership_entitlements')
            ->where('kind', 'membership')->select('id'))->count();

        foreach ($eligible as $entitlement) {
            if ($entitlement->booking_per_month !== null && $monthly >= $entitlement->booking_per_month) {
                continue;
            }
            $used = AddaBooking::query()->where('entitlement_id', $entitlement->id)->whereNull('cancelled_at')->count();
            if ($used < $entitlement->booking_total) {
                $values = ['user_id' => $member->id, 'entitlement_id' => $entitlement->id,
                    'booking_month' => $month, 'night_meal' => $meal, 'cancelled_at' => null];
                if ($booking === null) {
                    $event->bookings()->create($values);
                } else {
                    $booking->update($values);
                }

                return;
            }
        }

        throw ValidationException::withMessages(['booking' => __('community.quota_unavailable')]);
    }
}
