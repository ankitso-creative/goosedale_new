<?php

return [
    'provider' => env('PAYMENT_PROVIDER'),
    'mode' => env('PAYMENT_MODE', 'sandbox'),
    'refunds_enabled' => false,
    'worldpay' => [
        'service_key' => env('WORLDPAY_SERVICE_KEY'),
        'merchant_id' => env('WORLDPAY_MERCHANT_ID'),
    ],
    'stripe' => [
        'secret_key' => env('STRIPE_SECRET_KEY'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],
    'cybersource' => [
        'merchant_id' => env('CYBERSOURCE_MERCHANT_ID'),
        'profile_id' => env('CYBERSOURCE_PROFILE_ID'),
        'access_key' => env('CYBERSOURCE_ACCESS_KEY'),
        'secret_key' => env('CYBERSOURCE_SECRET_KEY'),
    ],
];
