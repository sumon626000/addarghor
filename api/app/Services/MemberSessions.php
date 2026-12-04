<?php

namespace App\Services;

use App\Enums\StaffRole;
use App\Models\HelpArticle;
use App\Models\Role;
use App\Models\User;
use App\Services\Payments\MembershipEntitlements;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MemberSessions
{
    public function __construct(private readonly PublicConfiguration $configuration) {}

    public function login(string $phone, string $device, string $locale): array
    {
        $user = User::query()->where('phone', $phone)->lockForUpdate()->first();
        if ($user === null) {
            $user = new User;
            $user->forceFill([
                'phone' => $phone, 'name' => '', 'language' => $locale,
                'password' => Str::random(48), 'role_id' => Role::query()->where('name', StaffRole::Member->value)->firstOrFail()->id,
            ])->save();
        }

        return $this->loginUser($user, $device);
    }

    public function loginUser(User $user, string $device): array
    {
        abort_unless($user->hasRole(StaffRole::Member), 403);
        $sessions = DB::table('member_sessions')->where('user_id', $user->id);
        if (! $this->configuration->snapshot()['flags']['single_device']) {
            $sessions->where('device_id', $device);
        }
        $sessions->delete();

        $id = (string) Str::uuid();
        [$tokens, $fields] = $this->newTokens();
        DB::table('member_sessions')->insert($fields + [
            'id' => $id, 'user_id' => $user->id, 'device_id' => $device, 'created_at' => now(),
        ]);
        app(MemberNotices::class)->record($user->id, 'login', 'login:'.$id);

        return $tokens + ['account' => $this->account($user)];
    }

    public function refresh(string $token): array
    {
        return DB::transaction(function () use ($token): array {
            $query = DB::table('member_sessions')->where('refresh_hash', hash('sha256', $token));
            $session = $query->lockForUpdate()->first();
            abort_if($session === null || Carbon::parse($session->refresh_expires_at)->isPast(), 401);

            [$tokens, $fields] = $this->newTokens();
            $query->update($fields);

            return $tokens;
        });
    }

    public function account(User $user): array
    {
        $flags = $this->configuration->snapshot()['flags'];
        $status = $user->account_status;
        if ($status === 'active' && $user->dob !== null
            && Carbon::parse($user->dob)->greaterThan(now()->subYears((int) $flags['min_age'])->startOfDay())) {
            $status = 'under_age';
        }

        return [
            'id' => $user->id,
            'nickname' => $user->nickname,
            'name' => $user->name,
            'profile_complete' => $user->consented_at !== null,
            'status' => $status, 'reason' => $user->account_reason,
            'language' => $user->language,
            'text_size' => (int) ($user->text_size ?? 100),
            'policy_consent_required' => $user->consented_at !== null && HelpArticle::needsConsent($user->id),
            'membership_required' => $flags['membership_required'] && ! $user->member_access_until?->isFuture()
                && app(MembershipEntitlements::class)->current($user) === null,
            'single_device' => $flags['single_device'],
        ];
    }

    private function newTokens(): array
    {
        $access = bin2hex(random_bytes(32));
        $refresh = bin2hex(random_bytes(32));

        return [
            ['access_token' => $access, 'refresh_token' => $refresh],
            [
                'access_hash' => hash('sha256', $access),
                'refresh_hash' => hash('sha256', $refresh),
                'access_expires_at' => now()->addMinutes(15),
                'refresh_expires_at' => now()->addDays(30),
                'updated_at' => now(),
            ],
        ];
    }
}
