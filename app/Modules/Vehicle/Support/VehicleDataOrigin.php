<?php

namespace App\Modules\Vehicle\Support;

use App\Modules\Vehicle\Models\Vehicle;
use BackedEnum;

/**
 * De dónde sale cada dato del coche. Un dato del usuario nunca lo pisa otro
 * motor; uno del catálogo que el usuario cambia pasa a ser suyo.
 */
final class VehicleDataOrigin
{
    public const CATALOG = 'catalogo';

    public const USER = 'usuario';

    // Reservados para fases futuras: datos que vendrán de los papeles o de la matrícula.
    public const PAPERS = 'papeles';

    public const PLATE = 'matricula';

    public const VALUES = [self::CATALOG, self::USER, self::PAPERS, self::PLATE];

    /** Campos que guardan su origen. */
    public const FIELDS = ['brand', 'model', 'year', 'fuel_type', 'power_hp', 'engine_cc', 'emissions_co2'];

    private const SPEC_FIELDS = ['power_hp', 'engine_cc'];

    /**
     * Origen que se guarda al dar de alta: solo para datos con valor.
     * Lo que el cliente no marca cuenta como escrito por el usuario.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $origins
     * @return array<string, string>
     */
    public static function forStore(array $data, array $origins): array
    {
        $stored = [];

        foreach (self::FIELDS as $field) {
            if (self::isEmpty(self::submittedValue($data, $field))) {
                continue;
            }

            $origin = $origins[$field] ?? self::USER;
            $stored[$field] = in_array($origin, self::VALUES, true) ? $origin : self::USER;
        }

        return $stored;
    }

    /**
     * Datos y origen que se guardan al editar.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $origins
     * @return array{data: array<string, mixed>, origins: array<string, string>}
     */
    public static function forUpdate(Vehicle $vehicle, array $data, array $origins): array
    {
        $saved = $vehicle->data_origin ?? [];
        $stored = [];

        foreach (self::FIELDS as $field) {
            $previous = self::storedValue($vehicle, $field);
            $value = self::isSubmitted($data, $field) ? self::submittedValue($data, $field) : $previous;

            if (self::isEmpty($value)) {
                continue;
            }

            $current = $saved[$field] ?? (self::isEmpty($previous) ? null : self::USER);
            $claimed = $origins[$field] ?? null;

            if ($current !== null && $current !== self::CATALOG) {
                // Un motor no pisa lo que no vino del catálogo.
                if ($claimed === self::CATALOG) {
                    if (! self::isEmpty($previous)) {
                        $data = self::withValue($data, $field, $previous);
                    }
                    $stored[$field] = $current;
                } else {
                    $stored[$field] = $current === self::USER ? self::USER : ($claimed ?? $current);
                }

                continue;
            }

            if ($current === self::CATALOG && ! self::sameValue($value, $previous)) {
                // El usuario ha cambiado un dato del catálogo: pasa a ser suyo.
                $stored[$field] = $claimed === self::CATALOG ? self::CATALOG : self::USER;

                continue;
            }

            $stored[$field] = $claimed ?? $current ?? self::USER;
        }

        return ['data' => $data, 'origins' => $stored];
    }

    private static function isSubmitted(array $data, string $field): bool
    {
        return in_array($field, self::SPEC_FIELDS, true)
            ? array_key_exists($field, $data['specs'] ?? [])
            : array_key_exists($field, $data);
    }

    private static function submittedValue(array $data, string $field): mixed
    {
        if (in_array($field, self::SPEC_FIELDS, true)) {
            return $data['specs'][$field] ?? null;
        }

        return $data[$field] ?? null;
    }

    private static function storedValue(Vehicle $vehicle, string $field): mixed
    {
        if (in_array($field, self::SPEC_FIELDS, true)) {
            return $vehicle->specs?->{$field};
        }

        $value = $vehicle->{$field};

        return $value instanceof BackedEnum ? $value->value : $value;
    }

    private static function withValue(array $data, string $field, mixed $value): array
    {
        if (in_array($field, self::SPEC_FIELDS, true)) {
            $data['specs'][$field] = $value;
        } else {
            $data[$field] = $value;
        }

        return $data;
    }

    private static function isEmpty(mixed $value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '');
    }

    private static function sameValue(mixed $a, mixed $b): bool
    {
        if (self::isEmpty($a) || self::isEmpty($b)) {
            return self::isEmpty($a) && self::isEmpty($b);
        }

        return (string) $a === (string) $b;
    }
}
