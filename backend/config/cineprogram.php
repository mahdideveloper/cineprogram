<?php

return [
    'avatar_disk' => env('AVATAR_DISK', 'public'),
    'media_disk' => env('MEDIA_DISK', env('FILESYSTEM_DISK', 'local')),
    // Central (non-tenant) domains. Tenants live on <slug>.<central domain>.
    // Add the .com domain here later, e.g. CENTRAL_DOMAINS="cineprogram.ir,cineprogram.com"
    'central_domains' => array_filter(array_map('trim', explode(',', env('CENTRAL_DOMAINS', 'cineprogram.ir,cineprogram.test,localhost,127.0.0.1')))),

    'otp' => [
        'ttl_minutes' => (int) env('OTP_TTL_MINUTES', 3),
        'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),
        'length' => 5,
    ],

    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'), // log | smsir
        'smsir' => [
            'api_key' => env('SMSIR_API_KEY'),
            'line_number' => env('SMSIR_LINE_NUMBER'),
            'otp_template_id' => env('SMSIR_OTP_TEMPLATE_ID'),
            'base_url' => env('SMSIR_BASE_URL', 'https://api.sms.ir/v1'),
        ],
    ],

    'payment' => [
        'driver' => env('PAYMENT_DRIVER', 'fake'), // fake | zibal
        'zibal' => [
            'merchant' => env('ZIBAL_MERCHANT', 'zibal'),
            'base_url' => env('ZIBAL_BASE_URL', 'https://gateway.zibal.ir'),
        ],
    ],

    'push' => [
        'driver' => env('PUSH_DRIVER', 'log'), // log | expo
        'expo_url' => 'https://exp.host/--/api/v2/push/send',
    ],

    // Defaults copied into each project's settings; producers change them per project.
    'project_defaults' => [
        'tracking_before_minutes' => 120,
        'tracking_after_minutes' => 180,
        'geofence_radius_m' => 200,
        'reminder_offsets' => [2880, 720, 180, 60],
        'late_after_minutes' => 10,
        'gps_silence_minutes' => 10,
        'reminder_channels' => ['push', 'in_app', 'sms'],
        'confirm_deadline_minutes' => 60,
    ],

    'export' => [
        // How long download links stay valid, and how long a workspace stays read-only after its contract ends.
        'grace_days' => (int) env('EXPORT_GRACE_DAYS', 30),
        'disk' => env('EXPORT_DISK', 'local'),
    ],
];
