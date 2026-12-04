<?php

return [
    'gateway' => env('PAYMENT_GATEWAY', 'disabled'),
    'expiry_reminder_days' => env('MEMBERSHIP_EXPIRY_REMINDER_DAYS', '7,3,1,0'),
    'uddoktapay' => [
        'base_url' => env('UDDOKTAPAY_BASE_URL'),
        'api_key' => env('UDDOKTAPAY_API_KEY'),
        'redirect_url' => env('UDDOKTAPAY_REDIRECT_URL'),
        'cancel_url' => env('UDDOKTAPAY_CANCEL_URL'),
        'webhook_url' => env('UDDOKTAPAY_WEBHOOK_URL'),
    ],
];
