<?php

namespace App\Http\Controllers;

use App\Enums\StaffRole;
use App\Http\Responses\ApiResponse;
use App\Models\Role;
use App\Models\User;
use App\Services\EmailChallenges;
use App\Services\MemberSessions;
use App\Services\PublicConfiguration;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class EmailMemberController
{
    public function start(Request $request, string $intent, EmailChallenges $otp): JsonResponse
    {
        $this->enabled();
        abort_unless(in_array($intent, ['register', 'login', 'forgot'], true), 404);
        $input = $request->validate(['email' => ['required', 'email', 'max:254'], 'device_id' => ['required', 'uuid'],
            'locale' => ['required', 'in:bn,en'], 'password' => $intent === 'forgot' ? ['prohibited'] : ['required', 'string', 'min:10', 'max:64']]);
        $email = strtolower($input['email']);
        abort_if(strlen($input['password'] ?? '') > 72, 422);
        $user = User::query()->whereRaw('lower(email) = ?', [$email])->first();
        if ($intent === 'register' && $user === null) {
            try {
                $user = User::query()->create(['name' => '', 'email' => $email, 'password' => $input['password'],
                    'role_id' => Role::query()->where('name', StaffRole::Member->value)->value('id')]);
                $user->forceFill(['language' => $input['locale'], 'email_password_enabled' => true])->save();
            } catch (UniqueConstraintViolationException) {
                $user = null;
            }
        }
        if ($intent !== 'forgot') {
            $hash = $user?->password ?? '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
            $passwordValid = Hash::check($input['password'], $hash);
            $valid = $passwordValid && $user?->hasRole(StaffRole::Member) && $user->email_password_enabled;
        } else {
            $valid = $user !== null && $this->recoverable($user);
        }

        return ApiResponse::success($otp->issue($email, $input['device_id'], $intent === 'forgot' ? 'reset' : 'login',
            $input['locale'], $valid ? $user : null), headers: ['Cache-Control' => 'no-store']);
    }

    public function verify(Request $request, EmailChallenges $otp, MemberSessions $sessions): JsonResponse
    {
        $this->enabled();
        $data = $this->code($request);
        $result = $otp->consume($data['challenge_id'], $data['device_id'], $data['code'], 'login', function (User $user) use ($data, $sessions): array {
            abort_unless($user->email_password_enabled, 403);
            $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();

            return $sessions->loginUser($user, $data['device_id']);
        });

        return $this->result($result);
    }

    public function reset(Request $request, EmailChallenges $otp): JsonResponse
    {
        $this->enabled();
        $data = $this->code($request, password: true);

        return $this->result($otp->consume($data['challenge_id'], $data['device_id'], $data['code'], 'reset', function (User $user) use ($data): array {
            abort_unless($this->recoverable($user), 403);
            $user->email_verified_at ??= now();
            $this->change($user, $data['password']);

            return ['saved' => true];
        }));
    }

    public function linkRequest(Request $request, EmailChallenges $otp): JsonResponse
    {
        $this->enabled();
        $user = $request->user();
        abort_unless($user->account_status === 'active', 403);
        $candidate = strtolower($request->validate(['email' => ['required', 'email', 'max:254']])['email']);
        $occupied = User::query()->whereRaw('lower(email) = ?', [$candidate])->where('id', '!=', $user->id)->exists();

        return ApiResponse::success($otp->issue($candidate, $request->attributes->get('member_session')->device_id,
            'link', $user->language === 'bn' ? 'bn' : 'en', $occupied ? null : $user));
    }

    public function link(Request $request, EmailChallenges $otp): JsonResponse
    {
        $this->enabled();
        $data = $this->code($request, password: true);
        $session = $request->attributes->get('member_session');
        abort_unless($session->device_id === $data['device_id'], 403);

        return $this->result($otp->consume($data['challenge_id'], $data['device_id'], $data['code'], 'link', function (User $user, string $email) use ($request, $data, $session): array {
            abort_unless($user->id === $request->user()->id && $user->account_status === 'active', 403);
            abort_if(User::query()->whereRaw('lower(email) = ?', [$email])->where('id', '!=', $user->id)->exists(), 409);
            try {
                $user->forceFill(['email' => $email, 'email_verified_at' => now()])->save();
            } catch (UniqueConstraintViolationException) {
                abort(409);
            }
            $this->change($user, $data['password'], $session->id);

            return ['saved' => true];
        }));
    }

    public function password(Request $request): JsonResponse
    {
        $this->enabled();
        $input = $request->validate(['current' => ['required', 'string', 'max:64'], 'password' => ['required', 'string', 'min:10', 'max:64']]);
        $session = $request->attributes->get('member_session');
        DB::transaction(function () use ($request, $input, $session): void {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($user->account_status === 'active' && $user->email_password_enabled && Hash::check($input['current'], $user->password), 403);
            $this->change($user, $input['password'], $session->id);
        });

        return ApiResponse::success(['saved' => true]);
    }

    private function recoverable(User $user): bool
    {
        return $user->hasRole(StaffRole::Member)
            && ($user->email_verified_at !== null
                || ($user->email_password_enabled && $user->phone === null && $user->consented_at === null));
    }

    private function enabled(): void
    {
        abort_unless(app(PublicConfiguration::class)->snapshot()['flags']['auth_method'] === 'email_otp', 403);
    }

    private function code(Request $request, bool $password = false): array
    {
        return $request->validate(['challenge_id' => ['required', 'uuid'], 'device_id' => ['required', 'uuid'],
            'code' => ['required', 'regex:/\A[0-9]{6}\z/'],
            'password' => $password ? ['required', 'string', 'min:10', 'max:64'] : ['prohibited']]);
    }

    private function result(?array $result): JsonResponse
    {
        return $result === null ? ApiResponse::failure('OTP_INVALID', 'The code is invalid or expired.', 422)
            : ApiResponse::success($result, headers: ['Cache-Control' => 'no-store']);
    }

    private function change(User $user, string $password, ?string $keep = null): void
    {
        abort_if(strlen($password) > 72, 422);
        $user->forceFill(['password' => $password, 'email_password_enabled' => true])->save();
        DB::table('member_sessions')->where('user_id', $user->id)->when($keep !== null, fn ($q) => $q->where('id', '!=', $keep))->delete();
        DB::table('email_challenges')->where('user_id', $user->id)->whereNull('used_at')->update(['used_at' => now()]);
    }
}
