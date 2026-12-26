<?php

namespace App\Modules\VehicleImport\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Impuesto de matriculación (IEDMT) de un coche usado que viene de otro país de la UE, con el método de
 * las órdenes anuales de precios medios: precio de las tablas × porcentaje del anexo IV, menos los
 * impuestos indirectos que ya lleva dentro ese precio.
 */
class RegistrationTaxCalculator
{
    /** Anexo IV: «hasta 1 año», «más de 1, hasta 2»… y «más de 12 años». */
    private const PERCENT_BY_YEARS = [100, 84, 67, 56, 47, 39, 34, 28, 24, 19, 17, 13, 10];

    private const DEFAULT_TOP_RATE = 14.75;

    /** Tipo del tramo de 200 g/km o más donde la comunidad ha fijado el suyo. */
    private const REGIONS = [
        'andalucia' => ['Andalucía', 16.9],
        'aragon' => ['Aragón', null],
        'asturias' => ['Asturias', 16.0],
        'baleares' => ['Illes Balears', 16.0],
        'cantabria' => ['Cantabria', 15.0],
        'castilla_la_mancha' => ['Castilla-La Mancha', null],
        'castilla_y_leon' => ['Castilla y León', null],
        'cataluna' => ['Cataluña', 16.0],
        'comunidad_valenciana' => ['Comunitat Valenciana', 16.0],
        'extremadura' => ['Extremadura', null],
        'galicia' => ['Galicia', null],
        'la_rioja' => ['La Rioja', null],
        'madrid' => ['Madrid', null],
        'murcia' => ['Murcia', 15.9],
    ];

    /** @return array<string, string> */
    public static function regions(): array
    {
        return array_map(fn (array $region) => $region[0], self::REGIONS);
    }

    /**
     * @return array{percent: int, market_value: float, rate: float, vat: float, base: float, amount: float}
     */
    public function calculate(
        float $tablePrice,
        CarbonInterface $firstRegistration,
        int $co2,
        string $region,
        ?float $ownRate = null,
    ): array {
        $percent = $this->percent($firstRegistration);
        $marketValue = $tablePrice * $percent / 100;
        $rate = $ownRate ?? $this->rate($co2, $region);
        $vat = $this->vatAt($firstRegistration);
        $base = $marketValue / (1 + ($vat + $rate) / 100);

        return [
            'percent' => $percent,
            'market_value' => round($marketValue, 2),
            'rate' => $rate,
            'vat' => $vat,
            'base' => round($base, 2),
            'amount' => round($base * $rate / 100, 2),
        ];
    }

    public function rate(int $co2, string $region): float
    {
        return match (true) {
            $co2 <= 120 => 0.0,
            $co2 < 160 => 4.75,
            $co2 < 200 => 9.75,
            default => self::REGIONS[$region][1] ?? self::DEFAULT_TOP_RATE,
        };
    }

    private function percent(CarbonInterface $firstRegistration): int
    {
        $today = CarbonImmutable::today();
        $start = CarbonImmutable::parse($firstRegistration)->startOfDay();
        $years = 0;

        while ($years < 12 && $start->addYearsNoOverflow($years + 1)->lt($today)) {
            $years++;
        }

        return self::PERCENT_BY_YEARS[$years];
    }

    /**
     * IVA general en España el día de la primera matriculación.
     */
    private function vatAt(CarbonInterface $date): float
    {
        return match (true) {
            $date->lt('1995-01-01') => 15.0,
            $date->lt('2010-07-01') => 16.0,
            $date->lt('2012-09-01') => 18.0,
            default => 21.0,
        };
    }
}
