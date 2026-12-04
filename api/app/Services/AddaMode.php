<?php

namespace App\Services;

use App\Enums\StaffPermission;
use App\Models\Adda;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AddaMode
{
    public function forMember(int $member): ?Adda
    {
        if (! app(PublicConfiguration::class)->snapshot()['flags']['adda_mode']) {
            return null;
        }

        return Adda::query()->whereIn('status', ['open', 'running'])->where('mode_disabled', false)
            ->where(fn ($q) => $q->whereBetween('starts_at', [now()->subHours(12), now()])
                ->orWhere(fn ($override) => $override->whereNotNull('mode_started_at')->where('mode_until', '>', now()))
                ->orWhere(function ($checkin) use ($member): void {
                    $checkin->where('starts_at', '>', now())->where('starts_at', '<=', now()->addMinutes(45))
                        ->whereIn('id', DB::table('adda_attendance')->where('user_id', $member)->where('method', 'qr')->select('adda_id'));
                }))
            ->whereHas('bookings', fn ($bookings) => $bookings->where('user_id', $member)->whereNull('cancelled_at')
                ->whereIn('entitlement_id', DB::table('membership_entitlements')->whereNull('revoked_at')->select('id')))
            ->orderByDesc('starts_at')->get()->first(fn (Adda $adda) => ($adda->mode_until ?? $adda->effectiveEnd())->isFuture());
    }

    public function override(User $staff, Adda $adda, string $state): void
    {
        abort_unless($staff->hasPermissionTo(StaffPermission::ManageAdda) || $staff->hasPermissionTo(StaffPermission::ModerateMessages), 403);
        DB::transaction(function () use ($staff, $adda, $state): void {
            $row = Adda::query()->lockForUpdate()->findOrFail($adda->id);
            abort_unless(in_array($state, ['start', 'stop', 'schedule'], true) && in_array($row->status, ['open', 'running'], true), 422);
            $row->forceFill(['mode_started_at' => $state === 'start' ? now() : null,
                'mode_until' => $state === 'start' ? now()->addHours(3) : null, 'mode_disabled' => $state === 'stop'])->save();
            app(AuditLogger::class)->record('adda.mode_'.$state, $row, actor: $staff);
        }, 3);
    }
}
