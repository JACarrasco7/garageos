<?php

namespace App\Modules\VehicleImport\Helpers;

class FuelTypeMapper
{
    private const FUEL_MAP = [
        'Petrol' => 'gasolina',
        'Diesel' => 'diesel',
        'TSI' => 'gasolina',
        'TDI' => 'diesel',
        'GTE' => 'hibrido',
        'FSI' => 'gasolina',
        'Electric' => 'electrico',
        'Hybrid' => 'hibrido',
        'GLP' => 'glp',
        'CNG' => 'cng',
    ];

    public static function toSpanish(string $fuelType): string
    {
        return self::FUEL_MAP[$fuelType] ?? 'otro';
    }

    public static function toTechnical(string $fuelType): string
    {
        $map = [
            'gasolina' => 'petrol',
            'diesel' => 'diesel',
            'electrico' => 'electric',
            'hibrido' => 'hybrid',
            'glp' => 'lp_gas',
            'cng' => 'cng',
        ];

        return $map[$fuelType] ?? 'unknown';
    }

    public static function getEcoLabelFromCo2(float $co2): string
    {
        if ($co2 <= 25) {
            return 'ECO';
        }
        if ($co2 <= 50) {
            return 'A';
        }
        if ($co2 <= 75) {
            return 'B';
        }
        if ($co2 <= 100) {
            return 'C';
        }
        if ($co2 <= 125) {
            return 'D';
        }
        if ($co2 <= 150) {
            return 'E';
        }

        return 'ECO_LABEL_UNKNOWN';
    }

    public static function getEuroStandardFromYear(int $year): string
    {
        if ($year >= 2020) {
            return 'EURO 6d';
        }
        if ($year >= 2015) {
            return 'EURO 6';
        }
        if ($year >= 2010) {
            return 'EURO 5';
        }
        if ($year >= 2005) {
            return 'EURO 4';
        }
        if ($year >= 2000) {
            return 'EURO 3';
        }
        if ($year >= 1995) {
            return 'EURO 2';
        }

        return 'EURO_1';
    }
}
