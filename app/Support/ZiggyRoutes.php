<?php

namespace App\Support;

use App\Models\User;

/**
 * Elige qué grupo de rutas se le mandan a Ziggy según quién entra.
 */
final class ZiggyRoutes
{
    public const GUEST = 'guest';

    public const AUTH = 'auth';

    public const ADMIN = 'admin';

    private const ADMIN_ROLES = ['admin', 'superadmin'];

    public static function forUser(?User $user): string
    {
        if ($user === null) {
            return self::GUEST;
        }

        return self::isAdmin($user) ? self::ADMIN : self::AUTH;
    }

    public static function current(): string
    {
        return self::forUser(auth()->user());
    }

    private static function isAdmin(User $user): bool
    {
        // Spatie guarda los roles en el modelo: varias llamadas en la misma petición hacen una sola consulta.
        return $user->hasAnyRole(...self::ADMIN_ROLES);
    }
}
