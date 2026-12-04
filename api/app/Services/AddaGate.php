<?php

namespace App\Services;

use App\Enums\StaffPermission;
use App\Enums\StaffRole;
use App\Models\Adda;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AddaGate
{
    public function issue(User $member, string $session): array
    {
        $account = app(MemberSessions::class)->account($member);
        abort_unless($account['status'] === 'active' && $account['profile_complete'], 403);
        $expiry = now()->addSeconds(60);
        $token = Crypt::encryptString(json_encode(['purpose' => 'adda-attendance', 'user' => $member->id,
            'session' => $session, 'expires' => $expiry->timestamp], JSON_THROW_ON_ERROR));

        return ['token' => $token, 'expires_at' => $expiry->toISOString()];
    }

    public function checkIn(User $staff, int $event, ?string $qr, ?string $nickname): array
    {
        Gate::forUser($staff)->authorize(StaffPermission::ManageAdda->value);
        $member = $qr !== null ? $this->resolveToken($qr) : User::query()->where('nickname', $nickname)->value('id');
        abort_unless(is_int($member) && $member > 0, 404);

        return DB::transaction(function () use ($staff, $event, $member, $qr): array {
            $adda = Adda::query()->lockForUpdate()->findOrFail($event);
            $user = User::query()->lockForUpdate()->findOrFail($member);
            $account = app(MemberSessions::class)->account($user);
            abort_unless($user->hasRole(StaffRole::Member) && $account['status'] === 'active' && $account['profile_complete'], 403);
            abort_unless(in_array($adda->status, ['open', 'running'], true)
                && now()->gte($adda->starts_at->copy()->subMinutes(45)) && now()->lt($adda->effectiveEnd()), 409);
            $booking = $adda->bookings()->where('user_id', $member)->whereNull('cancelled_at')->first();
            abort_if($booking === null, 403);
            $eligible = DB::table('membership_entitlements')->where('id', $booking->entitlement_id)->where('user_id', $member)
                ->whereNull('revoked_at')->where('starts_at', '<=', now())
                ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))->exists();
            abort_unless($eligible, 403);
            $previous = DB::table('adda_attendance')->where('booking_id', $booking->id)->first();
            if ($previous !== null) {
                return ['name' => $user->name, 'nickname' => $user->nickname, 'already_checked' => true];
            }
            if ($qr !== null) {
                abort_unless($this->resolveToken($qr) === $member, 403);
            }
            DB::table('adda_attendance')->insert(['adda_id' => $adda->id, 'user_id' => $member,
                'staff_id' => $staff->id, 'booking_id' => $booking->id, 'method' => $qr === null ? 'manual' : 'qr', 'checked_at' => now()]);
            app(AuditLogger::class)->record('adda.checked_in', $adda, after: ['member_id' => $member, 'method' => $qr === null ? 'manual' : 'qr'], actor: $staff);

            return ['name' => $user->name, 'nickname' => $user->nickname, 'already_checked' => false];
        }, 3);
    }

    private function resolveToken(string $token): int
    {
        try {
            $data = json_decode(Crypt::decryptString($token), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            abort(403);
        }
        abort_unless(is_array($data) && ($data['purpose'] ?? null) === 'adda-attendance'
            && is_int($data['expires'] ?? null) && $data['expires'] > Carbon::now()->timestamp, 403);
        abort_unless(DB::table('member_sessions')->where('id', $data['session'] ?? '')
            ->where('user_id', $data['user'] ?? 0)->where('refresh_expires_at', '>', now())->exists(), 403);

        return (int) $data['user'];
    }
}
