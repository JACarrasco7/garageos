<?php

return [
    // Avisos de Stripe para las suscripciones (Cashier). Secreto propio, aparte del de cobros.
    'webhook' => [
        'secret' => env('STRIPE_SUBSCRIPTION_WEBHOOK_SECRET'),
        'tolerance' => env('STRIPE_WEBHOOK_TOLERANCE', 300),
    ],
];
