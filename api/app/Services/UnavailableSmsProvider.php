<?php

namespace App\Services;

class UnavailableSmsProvider implements SmsProvider
{
    public function sendOtp(string $phone, string $code, string $locale): void
    {
        abort(503);
    }
}
