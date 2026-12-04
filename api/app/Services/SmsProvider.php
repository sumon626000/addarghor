<?php

namespace App\Services;

interface SmsProvider
{
    public function sendOtp(string $phone, string $code, string $locale): void;
}
