<?php

namespace App\Modules\Vehicle\Support;

use App\Modules\Vehicle\Models\Vehicle;
use Carbon\CarbonImmutable;

/**
 * Detecta kilómetros que saltan demasiado para pedir confirmación antes de guardarlos.
 */
class KmConfirmation
{
    public const MAX_JUMP_KM = 50000;

    public const MAX_KM_PER_DAY = 300;

    public static function messageFor(Vehicle $vehicle, ?int $km, ?string $date): ?string
    {
        if ($km === null || $km <= 0) {
            return null;
        }

        $current = (int) $vehicle->current_km;

        // El primer dato de un coche que aún no tiene kilómetros no pregunta.
        if ($current <= 0 || $km <= $current) {
            return null;
        }

        if ($km - $current > self::MAX_JUMP_KM) {
            return self::message($km, $current);
        }

        if ($date === null) {
            return null;
        }

        $last = KmTimeline::for($vehicle)->latestReading();
        $lastKm = $last['km'] ?? $current;
        $lastDate = $last['date'] ?? today()->toDateString();
        $days = (int) CarbonImmutable::parse($lastDate)->startOfDay()
            ->diffInDays(CarbonImmutable::parse($date)->startOfDay());

        if ($days >= 1 && $km - $lastKm > self::MAX_KM_PER_DAY * $days) {
            return self::message($km, $current);
        }

        return null;
    }

    public static function message(int $km, int $current): string
    {
        return 'Has puesto '.self::format($km).' km y el coche tenía '.self::format($current).'. ¿Es correcto?';
    }

    private static function format(int $value): string
    {
        return number_format($value, 0, ',', '.');
    }
}
