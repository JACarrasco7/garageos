<?php

namespace App\Modules\Maintenance\Support;

use App\Modules\Maintenance\Models\Workshop;
use Illuminate\Support\Str;

/**
 * Decide si dos fichas de taller son el mismo negocio: igual nombre (sin tildes)
 * y mismo telefono normalizado o a menos de 100 m.
 */
class WorkshopMatching
{
    public const MAX_DISTANCE_METERS = 100;

    /**
     * @param  array{name?: ?string, phone?: ?string, lat?: float|int|string|null, lng?: float|int|string|null}  $a
     * @param  array{name?: ?string, phone?: ?string, lat?: float|int|string|null, lng?: float|int|string|null}  $b
     */
    public static function isSame(array $a, array $b): bool
    {
        $name = self::normalizedName((string) ($a['name'] ?? ''));

        if ($name === '' || $name !== self::normalizedName((string) ($b['name'] ?? ''))) {
            return false;
        }

        $phone = self::normalizedPhone($a['phone'] ?? null);

        if ($phone !== null && $phone === self::normalizedPhone($b['phone'] ?? null)) {
            return true;
        }

        $meters = self::distanceMeters($a['lat'] ?? null, $a['lng'] ?? null, $b['lat'] ?? null, $b['lng'] ?? null);

        return $meters !== null && $meters < self::MAX_DISTANCE_METERS;
    }

    /**
     * @param  array{name?: ?string, phone?: ?string, lat?: float|int|string|null, lng?: float|int|string|null}  $workshop
     */
    public static function matchingWorkshop(array $workshop, iterable $candidates): ?Workshop
    {
        $fallback = null;

        foreach ($candidates as $candidate) {
            if (! $candidate instanceof Workshop || ! self::isSame($workshop, $candidate->only(['name', 'phone', 'lat', 'lng']))) {
                continue;
            }

            if ($candidate->user_id === null) {
                return $candidate;
            }

            $fallback ??= $candidate;
        }

        return $fallback;
    }

    public static function normalizedName(string $name): string
    {
        $plain = mb_strtolower(Str::ascii($name));
        $plain = preg_replace('/[^a-z0-9]+/', ' ', $plain) ?? '';

        return trim($plain);
    }

    public static function normalizedPhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        // «+34 959 123 456» y «959123456» son el mismo telefono.
        if (strlen($digits) > 9 && str_starts_with($digits, '34')) {
            $digits = substr($digits, -9);
        }

        return $digits;
    }

    public static function distanceMeters(mixed $latA, mixed $lngA, mixed $latB, mixed $lngB): ?float
    {
        if (! is_numeric($latA) || ! is_numeric($lngA) || ! is_numeric($latB) || ! is_numeric($lngB)) {
            return null;
        }

        $earthRadius = 6371000;
        $latFrom = deg2rad((float) $latA);
        $lngFrom = deg2rad((float) $lngA);
        $latTo = deg2rad((float) $latB);
        $lngTo = deg2rad((float) $lngB);

        $latDelta = $latTo - $latFrom;
        $lngDelta = $lngTo - $lngFrom;

        $angle = 2 * asin(sqrt(
            sin($latDelta / 2) ** 2 + cos($latFrom) * cos($latTo) * sin($lngDelta / 2) ** 2,
        ));

        return round($earthRadius * $angle, 2);
    }
}
