<?php

namespace App\Support;

use Throwable;

/**
 * Envía correos de cuenta sin que un fallo del proveedor rompa la petición.
 */
final class MailDelivery
{
    public const FAILURE_MESSAGE = 'No hemos podido enviar el correo. Inténtalo más tarde.';

    public static function attempt(callable $send): bool
    {
        try {
            $send();

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
