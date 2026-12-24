<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Vehicle Database Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the curated vehicle database used in the vehicle wizard.
    | This includes scraping settings, data sources, and validation rules.
    |
    */

    'database_path' => database_path('json/vehicle_database.json'),
    'backup_path' => database_path('json/backups'),

    'scraping' => [
        'enabled' => env('VEHICLE_SCRAPING_ENABLED', true),
        'use_scraperapi' => env('SCRAPERAPI_API_KEY', false),
        'default_language' => env('VEHICLE_SCRAPING_LANG', 'en'),
        'request_delay_ms' => env('VEHICLE_SCRAPING_DELAY', 1000),
        'max_retries' => env('VEHICLE_SCRAPING_RETRIES', 3),
    ],

    'sources' => [
        'primary' => [
            'wikipedia_en' => 'https://en.wikipedia.org',
            'wikipedia_es' => 'https://es.wikipedia.org',
            'wikipedia_de' => 'https://de.wikipedia.org',
        ],
        'secondary' => [
            'official_sites' => true,
            'technical_sheets' => true,
            'forum_data' => false,
        ],
    ],

    'validation' => [
        'strict_mode' => env('VEHICLE_VALIDATION_STRICT', true),
        'allow_user_corrections' => env('VEHICLE_ALLOW_USER_CORRECTIONS', true),
        'log_invalid_combinations' => env('VEHICLE_LOG_INVALID', true),
    ],

    'cache' => [
        'enabled' => env('VEHICLE_CACHE_ENABLED', true),
        'ttl_hours' => env('VEHICLE_CACHE_TTL', 168), // 1 week
        'store' => env('VEHICLE_CACHE_STORE', 'file'),
    ],

    'brands_priority' => [
        'high' => ['Volkswagen', 'Seat', 'Renault', 'Peugeot', 'Citroën', 'Ford'],
        'medium' => ['BMW', 'Mercedes-Benz', 'Audi', 'Opel', 'Toyota'],
        'low' => ['Hyundai', 'Kia', 'Nissan', 'Mazda', 'Suzuki'],
    ],
];
