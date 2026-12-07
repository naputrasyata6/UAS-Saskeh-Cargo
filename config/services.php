<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'openweather' => [
        'key' => env('OPENWEATHER_API_KEY'),
        'base_url' => env('OPENWEATHER_BASE_URL', 'https://api.openweathermap.org/data/2.5'),
        'timeout' => (int) env('EXTERNAL_API_TIMEOUT', 5),
    ],

    'openmeteo' => [
        'base_url' => env('OPENMETEO_BASE_URL', 'https://api.open-meteo.com/v1'),
        'timeout' => (int) env('EXTERNAL_API_TIMEOUT', 5),
    ],

    'nominatim' => [
        'base_url' => env('NOMINATIM_BASE_URL', 'https://nominatim.openstreetmap.org'),
        'user_agent' => env('NOMINATIM_USER_AGENT', 'SaskehCargoPlatform/1.0 (operations@saskehcargo.com)'),
        'timeout' => (int) env('EXTERNAL_API_TIMEOUT', 5),
    ],

    'ais' => [
        'provider' => env('AIS_PROVIDER', 'aisstream'),
        'stale_minutes' => (int) env('AIS_STALE_MINUTES', 30),
        'cache_ttl' => (int) env('AIS_CACHE_TTL', 120),
        'aisstream' => [
            'api_key' => env('AISSTREAM_API_KEY'),
            'ws_url' => env('AISSTREAM_WS_URL', 'wss://stream.aisstream.io/v0/stream'),
            'timeout' => (int) env('AISSTREAM_TIMEOUT', 8),
            'bounding_boxes' => env('AISSTREAM_BOUNDING_BOXES'),
        ],
        'vesselfinder' => [
            'api_key' => env('VESSELFINDER_API_KEY'),
            'base_url' => env('VESSELFINDER_BASE_URL', 'https://api.vesselfinder.com'),
            'timeout' => (int) env('AIS_HTTP_TIMEOUT', 8),
        ],
        'marinetraffic' => [
            'api_key' => env('MARINETRAFFIC_API_KEY'),
            'base_url' => env('MARINETRAFFIC_BASE_URL', 'https://services.marinetraffic.com/api'),
            'timeout' => (int) env('AIS_HTTP_TIMEOUT', 8),
        ],
    ],

];
