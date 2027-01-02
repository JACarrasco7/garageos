<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * Elige qué grupo de rutas se le mandan a Ziggy según quién entra.
 */
final class ZiggyRoutes
{
    public const GUEST = 'guest';

    public const AUTH = 'auth';

    public const ADMIN = 'admin';

    private const ADMIN_ROLES = ['admin', 'superadmin'];

    private const REQUEST_KEY = 'ziggy_routes_group';

    public static function forUser(?User $user): string
    {
        if ($user === null) {
            return self::GUEST;
        }

        return self::isAdmin($user) ? self::ADMIN : self::AUTH;
    }

    public static function current(?Request $request = null): string
    {
        $request ??= request();

        if (! $request->attributes->has(self::REQUEST_KEY)) {
            $request->attributes->set(self::REQUEST_KEY, self::forUser($request->user()));
        }

        return $request->attributes->get(self::REQUEST_KEY);
    }

    private static function isAdmin(User $user): bool
    {
        // Consulta directa: una sola vez por petición y sin depender de si la relación ya estaba cargada.
        return $user->roles()->whereIn('name', self::ADMIN_ROLES)->exists();
    }
}
