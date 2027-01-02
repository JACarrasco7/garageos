<?php

namespace App\Modules\Alerts\Support;

/**
 * Comprueba que la dirección de un dispositivo sea de un servicio de push conocido y por https.
 * Es lo que impide que /push/subscribe o el envío de avisos hagan peticiones a direcciones
 * internas o ajenas (SSRF). La lista sale de config/webpush.php.
 */
final class PushEndpoint
{
    public static function isAllowed(string $url): bool
    {
        $parts = parse_url($url);

        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }

        if (strtolower($parts['scheme']) !== 'https') {
            return false;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        if (isset($parts['port']) && (int) $parts['port'] !== 443) {
            return false;
        }

        $host = strtolower(rtrim($parts['host'], '.'));

        foreach ((array) config('webpush.allowed_hosts', []) as $pattern) {
            if (self::matches($host, strtolower((string) $pattern))) {
                return true;
            }
        }

        return false;
    }

    private static function matches(string $host, string $pattern): bool
    {
        if ($pattern === '') {
            return false;
        }

        if (! str_starts_with($pattern, '*.')) {
            return $host === $pattern;
        }

        $suffix = substr($pattern, 1);

        return str_ends_with($host, $suffix) && strlen($host) > strlen($suffix);
    }
}
