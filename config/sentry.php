<?php

return [

    'dsn' => env('SENTRY_LARAVEL_DSN'),

    // No enviar datos personales (IP, cookies, cuerpo de la petición) al servicio de errores.
    'send_default_pii' => false,

    // Muestreo bajo por defecto para no gastar cuota ni ralentizar.
    'traces_sample_rate' => (float) env('SENTRY_TRACES_SAMPLE_RATE', 0.05),

    'profiles_sample_rate' => (float) env('SENTRY_PROFILES_SAMPLE_RATE', 0.0),

    'attach_stacktrace' => false,
    'max_breadcrumbs' => 20,

];
