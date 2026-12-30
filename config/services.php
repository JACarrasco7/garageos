<?php

use App\Support\DeepSeekKey;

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
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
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
    'stripe' => [
        'key' => env('STRIPE_PUBLISHABLE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'client_id' => env('STRIPE_CLIENT_ID'),
        'webhook' => [
            'secret' => env('STRIPE_WEBHOOK_SECRET'),
        ],
    ],
    'cochesnet' => [
        'key' => env('SERVICES_COCHESNET_KEY'),
    ],
    'vehicle_lookup' => [
        'driver' => env('VEHICLE_LOOKUP_DRIVER'),
        'apivehiculo' => [
            'api_key' => env('APIVEHICULO_API_KEY'),
            'base_url' => env('APIVEHICULO_BASE_URL', 'https://api.apivehiculo.com/v1'),
            'timeout' => 30,
            'daily_limit_per_user' => (int) env('APIVEHICULO_DAILY_LIMIT_PER_USER', 5),
            'daily_limit' => (int) env('APIVEHICULO_DAILY_LIMIT', 30),
        ],
    ],
    'ocr' => [
        'api_key' => env('OCR_API_KEY'),
    ],

    'scraperapi' => [
        'api_key' => env('SCRAPERAPI_API_KEY'),
        'base_url' => env('SCRAPERAPI_BASE_URL', 'https://api.scraperapi.com'),
    ],

    'google_places' => [
        'api_key' => env('GOOGLE_PLACES_API_KEY'),
        'daily_limit' => (int) env('GOOGLE_PLACES_DAILY_LIMIT', 30),
    ],

    'mistral' => [
        'api_key' => env('MISTRAL_API_KEY'),
        'model' => env('MISTRAL_MODEL', 'mistral-small-latest'),
        'base_url' => env('MISTRAL_BASE_URL', 'https://api.mistral.ai/v1'),
        'max_tokens' => (int) env('MISTRAL_MAX_TOKENS', 512),
        'temperature' => (float) env('MISTRAL_TEMPERATURE', 0.3),
        'timeout' => (int) env('MISTRAL_TIMEOUT', 30),
    ],

    'deepseek' => [
        'api_key' => DeepSeekKey::resolve(env('DEEPSEEK_API_KEY'), env('DEEPSEEK_KEY_FILE')),
        'base_url' => env('DEEPSEEK_BASE_URL', 'https://api.deepseek.com'),
        'model' => env('DEEPSEEK_MODEL', 'deepseek-flash'),
        'timeout' => (int) env('DEEPSEEK_TIMEOUT', 30),
        'daily_limit' => (int) env('DEEPSEEK_DAILY_LIMIT', 20),
    ],

    'openrouter' => [
        'api_key' => env('OPENROUTER_API_KEY'),
        'model' => env('OPENROUTER_MODEL', 'nvidia/nemotron-3.5-super-vl:free'),
        'base_url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
        'max_tokens' => (int) env('OPENROUTER_MAX_TOKENS', 1024),
        'temperature' => (float) env('OPENROUTER_TEMPERATURE', 0),
        'timeout' => (int) env('OPENROUTER_TIMEOUT', 45),
    ],

    'document_ai' => [
        'provider' => env('DOC_AI_PROVIDER', 'deepseek'),
        'fallback' => env('DOC_AI_FALLBACK'),
        'daily_limit_per_user' => (int) env('DOC_AI_DAILY_LIMIT_PER_USER', 20),
        'daily_limit' => (int) env('DOC_AI_DAILY_LIMIT', 60),
    ],
];
