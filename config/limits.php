<?php

return [
    // Freno al spam: peticiones por minuto.
    'register' => ['per_minute' => (int) env('LIMIT_REGISTER_PER_MINUTE', 5)],
    'public_vehicle' => ['per_minute' => (int) env('LIMIT_PUBLIC_VEHICLE_PER_MINUTE', 30)],
    'vehicle_api' => ['per_minute' => (int) env('LIMIT_VEHICLE_API_PER_MINUTE', 30)],
    // El formulario de coche consulta marcas y modelos en cadena: tope holgado.
    'vehicle_catalog' => ['per_minute' => (int) env('LIMIT_VEHICLE_CATALOG_PER_MINUTE', 240)],
    'contact' => ['per_minute' => (int) env('LIMIT_CONTACT_PER_MINUTE', 10)],
    'quotes' => ['per_minute' => (int) env('LIMIT_QUOTES_PER_MINUTE', 10)],
    'reports' => ['per_minute' => (int) env('LIMIT_REPORTS_PER_MINUTE', 10)],
    'comments' => ['per_minute' => (int) env('LIMIT_COMMENTS_PER_MINUTE', 10)],
    'messages' => ['per_minute' => (int) env('LIMIT_MESSAGES_PER_MINUTE', 20)],
    'uploads' => [
        'per_minute' => (int) env('LIMIT_UPLOADS_PER_MINUTE', 20),
        'per_day' => (int) env('LIMIT_UPLOADS_PER_DAY', 200),
    ],
    // Cuesta dinero: tope por minuto, por usuario al día y global al día.
    'assistant' => [
        'per_minute' => (int) env('LIMIT_ASSISTANT_PER_MINUTE', 15),
        'daily_per_user' => (int) env('LIMIT_ASSISTANT_DAILY_PER_USER', 30),
        'daily_global' => (int) env('LIMIT_ASSISTANT_DAILY_GLOBAL', 300),
    ],
];
