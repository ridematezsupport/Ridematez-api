<?php

return [
    /*
    |--------------------------------------------------------------------------
    | OTP Delivery Driver
    |--------------------------------------------------------------------------
    | Supported: "log" (saves OTP to storage/logs/laravel.log for local dev)
    */
    'driver' => env('OTP_DRIVER', 'log'),

    /*
    |--------------------------------------------------------------------------
    | Code Configuration
    |--------------------------------------------------------------------------
    */
    'length' => (int) env('OTP_LENGTH', 6),
    'ttl_minutes' => (int) env('OTP_TTL_MINUTES', 5),
    'resend_after_seconds' => (int) env('OTP_RESEND_AFTER_SECONDS', 60),

    /*
    |--------------------------------------------------------------------------
    | Expose OTP in API Response (LOCAL DEVELOPMENT ONLY)
    |--------------------------------------------------------------------------
    */
    'expose_in_response' => (bool) env('OTP_EXPOSE_IN_RESPONSE', false),
];
