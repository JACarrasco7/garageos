<?php

namespace App\Support;

use Throwable;

/**
 * Envía correos de cuenta sin que un fallo del proveedor rompa la petición.
 */
final class MailDelivery
{
    public const FAILURE_MESSAGE = 'No hemos podido enviar el correo. Inténtalo más tarde.';

    public static function attempt(callable $send, string $kind = 'Correo de cuenta'): bool
    {
        try {
            $send();

            return true;
        } catch (Throwable $e) {
            EmailFailures::record($kind, $e);
            report($e);

            return false;
        }
    }
}
