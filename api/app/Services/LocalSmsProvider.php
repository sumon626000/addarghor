<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class LocalSmsProvider implements SmsProvider
{
    public function sendOtp(string $phone, string $code, string $locale): void
    {
        abort_unless(app()->environment('local', 'testing'), 503);

        Cache::put(self::key($phone), $code, now()->addMinutes(5));
    }

    public static function key(string $phone): string
    {
        return 'local-sms:'.hash_hmac('sha256', $phone, (string) config('app.key'));
    }
}
