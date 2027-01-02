<?php

return [
    // Cobros entre usuarios y Stripe Connect: apagados hasta que se vayan a usar.
    'peer_payments_enabled' => (bool) env('BILLING_PEER_PAYMENTS_ENABLED', false),

    // La comisión de la plataforma la fija el servidor, nunca el visitante.
    'platform_fee_percent' => (float) env('BILLING_PLATFORM_FEE_PERCENT', 8.00),
];
