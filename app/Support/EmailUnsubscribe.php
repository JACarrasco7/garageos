<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\URL;

/**
 * Enlace firmado para dejar de recibir un tipo de correo sin entrar en la cuenta.
 */
final class EmailUnsubscribe
{
    public static function url(User $user, string $type): string
    {
        return URL::signedRoute('email.unsubscribe', [
            'user' => $user->id,
            'type' => $type,
        ]);
    }

    public static function confirmUrl(User $user, string $type): string
    {
        return URL::signedRoute('email.unsubscribe.confirm', [
            'user' => $user->id,
            'type' => $type,
        ]);
    }
}
