<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

class OtpCodes
{
    public function __construct(private readonly SmsProvider $sms) {}

    public static function normalizePhone(string $input): string
    {
        if (preg_match('/\A01[3-9][0-9]{8}\z/', $input)) {
            return '+88'.$input;
        }

        abort_unless(preg_match('/\A\+8801[3-9][0-9]{8}\z/', $input), 422);

        return $input;
    }

    public function send(string $phone, string $device, string $ip, string $locale): array
    {
        $id = (string) Str::uuid();
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::lock('member-otp-issuance', 10)->block(3, function () use ($phone, $device, $ip, $id, $code): void {
            $limits = [
                ['phone-resend', $phone, 1, 60],
                ['phone-hour', $phone, 5, 3600],
                ['phone-day', $phone, 10, 86400],
                ['device-day', $device, 12, 86400],
                ['ip-hour', $ip, 30, 3600],
            ];
            $counters = [];
            foreach ($limits as [$scope, $value, $limit, $seconds]) {
                $key = 'otp:'.$scope.':'.hash_hmac('sha256', $value, (string) config('app.key'));
                if (RateLimiter::tooManyAttempts($key, $limit)) {
                    abort(429, headers: ['Retry-After' => (string) RateLimiter::availableIn($key)]);
                }
                $counters[$key] = $seconds;
            }

            DB::table('otp_codes')->upsert([[
                'phone' => $phone, 'id' => $id, 'device_id' => $device,
                'digest' => $this->digest($id, $code), 'attempts' => 0,
                'created_at' => now(), 'expires_at' => now()->addMinutes(5),
            ]], ['phone'], ['id', 'device_id', 'digest', 'attempts', 'created_at', 'expires_at']);

            foreach ($counters as $key => $seconds) {
                RateLimiter::hit($key, $seconds);
            }
        });

        try {
            $this->sms->sendOtp($phone, $code, $locale);
        } catch (Throwable) {
            DB::table('otp_codes')->where('id', $id)->delete();
            abort(503);
        }

        return ['challenge_id' => $id, 'expires_in' => 300, 'resend_after' => 60];
    }

    public function verify(string $id, string $device, string $code, Closure $verified): mixed
    {
        return DB::transaction(function () use ($id, $device, $code, $verified): mixed {
            $query = DB::table('otp_codes')->where('id', $id)->where('device_id', $device);
            $challenge = $query->lockForUpdate()->first();
            if ($challenge === null || Carbon::parse($challenge->expires_at)->isPast()) {
                return 'OTP_EXPIRED';
            }
            if ($challenge->attempts >= 5) {
                return 'OTP_LOCKED';
            }
            if (! hash_equals($challenge->digest, $this->digest($id, $code))) {
                $query->increment('attempts');

                return $challenge->attempts === 4 ? 'OTP_LOCKED' : 'OTP_INVALID';
            }

            $query->delete();

            return $verified($challenge->phone);
        });
    }

    private function digest(string $id, string $code): string
    {
        return hash_hmac('sha256', $id.':'.$code, (string) config('app.key'));
    }
}
