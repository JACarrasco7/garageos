<?php

namespace App\Modules\Vehicle\Support;

class VehicleParts
{
    public const NUMERIC_FIELDS = [
        'oil_liters',
        'pressure_front',
        'pressure_rear',
        'battery_ah',
        'battery_cranking_amps',
    ];

    /**
     * Guarda solo lo que se ha rellenado, con los decimales ya normalizados.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    public static function normalize(array $data): ?array
    {
        $parts = [];

        foreach ($data as $field => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $parts[$field] = in_array($field, self::NUMERIC_FIELDS, true) ? (float) $value : $value;
        }

        return $parts === [] ? null : $parts;
    }
}
