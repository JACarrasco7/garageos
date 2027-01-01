<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;

/**
 * LISTENER DESACTIVADO — Suscripciones en standby.
 *
 * Pendiente de reactivar cuando el sistema de pagos esté operativo.
 *
 * @see docs/SYSTEM_ROLES_SUBSCRIPTIONS.md
 */
class AssignRoleOnSubscription
{
    public function handle(Login $event): void
    {
        // Suscripciones en standby — no sincronizar roles aquí.
    }
}
