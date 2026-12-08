<?php
return [
    'fcm' => [
        'enabled' => env('FCM_ENABLED', false),
        'service_account_path' => env('FCM_SERVICE_ACCOUNT_PATH'),
    ],'uddoktapay'=>['base_url'=>env('UDDOKTAPAY_BASE_URL'),'key'=>env('UDDOKTAPAY_API_KEY')]];
