<?php

return [
    /*
     * Modo de scraping:
     *  - 'conservative': respeta rate limits, reintentos mínimos, pausas largas
     *  - 'balanced':     comportamiento por defecto
     *  - 'aggressive':   más rápido pero mayor riesgo de baneo
     */
    'mode' => env('SCRAPE_MODE', 'conservative'),

    'circuit_breaker' => [
        // Tras N fallos consecutivos de un dominio, se bloquea durante cooldown
        'failure_threshold' => env('SCRAPE_CB_THRESHOLD', 3),
        // Tiempo de bloqueo tras alcanzar el umbral (segundos)
        'cooldown_seconds' => env('SCRAPE_CB_COOLDOWN', 1800), // 30 min por defecto
        // Máximo backoff aplicado entre intentos del mismo dominio
        'max_backoff_seconds' => env('SCRAPE_CB_MAX_BACKOFF', 7200), // 2h
    ],

    'rate_limit' => [
        // Requests máximas por minuto al mismo dominio
        'per_minute' => env('SCRAPE_RATE_PER_MIN', 4),
        // Jitter aleatorio entre requests (segundos mín-máx)
        'jitter_min' => env('SCRAPE_JITTER_MIN', 1.0),
        'jitter_max' => env('SCRAPE_JITTER_MAX', 4.0),
        // Si el rate limit se activa, esperar este tiempo antes de reintentar
        'cool_down_on_limit' => env('SCRAPE_RL_COOLDOWN', 60),
    ],

    'cache' => [
        // TTL del cache de HTML scrapeado correctamente (segundos)
        'success_ttl' => env('SCRAPE_CACHE_SUCCESS', 86400), // 24h
        // TTL del cache de errores (no reintentar antes de este tiempo)
        'failure_ttl' => env('SCRAPE_CACHE_FAILURE', 1800), // 30 min
    ],

    'apify' => [
        // API token de Apify (https://console.apify.com/account/integrations)
        'token' => env('APIFY_API_TOKEN'),
        // Actor principal: 3x1t/mobile-de-scraper-ppr (PPR = Pay Per Result, ~4cr/url)
        'actor_id' => env('APIFY_ACTOR_ID', '3x1t~mobile-de-scraper-ppr'),
        // Timeout máximo de espera (segundos)
        'timeout' => env('APIFY_TIMEOUT', 90),
    ],

    'strategies' => [
        // Estrategias habilitadas y su orden de intento
        // Solo se usan cuando el circuit breaker está abierto
        'mobile_de' => [
            'apify',
            'firecrawl',
            'scrapingbee_stealth',
            'scrapingbee_premium',
            'scraperapi',
            'mobile_api',
        ],
    ],

    'user_agents' => [
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Safari/605.1.15',
        'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:127.0) Gecko/20100101 Firefox/127.0',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:127.0) Gecko/20100101 Firefox/127.0',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36 Edg/126.0.0.0',
    ],

    'accept_languages' => [
        'de-DE,de;q=0.9,en-US;q=0.8,en;q=0.7',
        'de-DE,de;q=0.9',
        'en-US,en;q=0.9,de;q=0.8',
    ],

    'referers' => [
        'https://www.google.de/',
        'https://www.google.com/',
        'https://duckduckgo.com/',
        'https://www.bing.com/',
    ],
];
