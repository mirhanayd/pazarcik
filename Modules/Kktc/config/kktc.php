<?php

declare(strict_types=1);

return [
    'brand' => env('APP_NAME', 'Pazarcık'),

    'contact_email' => env('KKTC_CONTACT_EMAIL', ''),

    'country' => [
        'name' => 'KKTC',
        'code' => 'KKT',
        'phone_code' => '+90',
    ],

    'currencies' => ['TRY', 'GBP', 'EUR', 'USD'],

    'listing_expiry_days' => (int) env('KKTC_LISTING_EXPIRY_DAYS', 30),

    'max_images' => 10,

    'max_image_kb' => 8192,

    'report_unpublish_threshold' => 3,

    'realtime' => [
        'key' => env('REVERB_APP_KEY'),
        'host' => env('KKTC_REVERB_PUBLIC_HOST', env('REVERB_HOST')),
        'port' => (int) env('KKTC_REVERB_PUBLIC_PORT', env('REVERB_PORT', 443)),
        'scheme' => env('KKTC_REVERB_PUBLIC_SCHEME', env('REVERB_SCHEME', 'https')),
    ],

    'push' => [
        'enabled' => (bool) env('KKTC_PUSH_ENABLED', true),

        'expo_access_token' => env('EXPO_ACCESS_TOKEN'),
    ],

    'ai' => [
        'provider' => env('KKTC_AI_PROVIDER', env('QUICK_LISTING_AI_PROVIDER', 'openai')),
        'model' => env('KKTC_AI_MODEL', env('QUICK_LISTING_AI_MODEL')),
        'daily_limit_per_user' => (int) env('KKTC_AI_DAILY_LIMIT', 30),
        'moderation_enabled' => (bool) env('KKTC_AI_MODERATION', false),
    ],
];
