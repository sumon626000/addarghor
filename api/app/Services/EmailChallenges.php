<?php

namespace App\Services;

use App\Mail\EmailChallengeCode;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class EmailChallenges
{
    public function issue(string $email, string $device, string $purpose, string $language, ?User $user): array
    {
        $emailKey = hash_hmac('sha256', $email, config('app.key'));
        abort_if(RateLimiter::tooManyAttempts('email-otp:'.$emailKey, 5), 429);
        abort_unless(RateLimiter::attempt('email-otp-cooldown:'.$emailKey, 1, static fn () => true, 60), 429);
        RateLimiter::hit('email-otp:'.$emailKey, 3600);
        $id = (string) Str::uuid();
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        DB::table('email_challenges')->insert(['id' => $id, 'user_id' => $user?->id, 'email_key' => $emailKey,
            'code_hash' => $this->hash($id, $code), 'purpose' => $purpose, 'device_id' => $device,
            'candidate' => $purpose === 'link' && $user !== null ? Crypt::encryptString($email) : null,
            'expires_at' => now()->addMinutes(5), 'created_at' => now()]);
        if ($user !== null) {
            Mail::to($email)->locale($language)->queue(new EmailChallengeCode($code));
        }

        return ['challenge_id' => $id, 'resend_after' => 60];
    }

    public function consume(string $id, string $device, string $code, string $purpose, callable $apply): ?array
    {
        return DB::transaction(function () use ($id, $device, $code, $purpose, $apply): ?array {
            $challenge = DB::table('email_challenges')->where('id', $id)->where('device_id', $device)
                ->where('purpose', $purpose)->lockForUpdate()->first();
            if ($challenge === null || $challenge->used_at !== null || $challenge->attempts >= 5 || now()->gte($challenge->expires_at)) {
                return null;
            }
            DB::table('email_challenges')->where('id', $id)->increment('attempts');
            if (! hash_equals($challenge->code_hash, $this->hash($id, $code)) || $challenge->user_id === null) {
                return null;
            }
            $user = User::query()->lockForUpdate()->find($challenge->user_id);
            $email = $purpose === 'link' && $challenge->candidate ? Crypt::decryptString($challenge->candidate) : strtolower($user?->email ?? '');
            if ($user === null || ! hash_equals($challenge->email_key, hash_hmac('sha256', $email, config('app.key')))) {
                return null;
            }
            DB::table('email_challenges')->where('id', $id)->update(['used_at' => now()]);

            return $apply($user, $email);
        }, 3);
    }

    private function hash(string $id, string $code): string
    {
        return hash_hmac('sha256', $id.':'.$code, config('app.key'));
    }
}
