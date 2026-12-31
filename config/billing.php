<?php

return [
    // Cobros entre usuarios y Stripe Connect: apagados hasta que se vayan a usar.
    'peer_payments_enabled' => (bool) env('BILLING_PEER_PAYMENTS_ENABLED', false),
];
