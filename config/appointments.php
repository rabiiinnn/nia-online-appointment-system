<?php

return [
    'booking' => [
        'captcha_enabled' => env('APPOINTMENT_CAPTCHA_ENABLED', true),
        'captcha_driver' => env('APPOINTMENT_CAPTCHA_DRIVER', 'recaptcha'),
        'captcha_ttl_minutes' => (int) env('APPOINTMENT_CAPTCHA_TTL_MINUTES', 10),

        'rate_limits' => [
            'per_minute' => (int) env('APPOINTMENT_BOOKING_PER_MINUTE', 5),
            'per_hour' => (int) env('APPOINTMENT_BOOKING_PER_HOUR', 20),
            'per_phone_per_day' => (int) env('APPOINTMENT_BOOKING_PER_PHONE_PER_DAY', 3),
        ],
    ],

    'notifications' => [
        'poll_seconds' => (int) env('APPOINTMENT_NOTIFICATION_POLL_SECONDS', 20),
    ],
];
