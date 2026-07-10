<?php

namespace App\Modules\VehicleImport\Services;

use InvalidArgumentException;

class IedmtCalculatorService
{
    private const DEPRECIATION = [
        0 => 1.00, 1 => 0.84, 2 => 0.67, 3 => 0.56, 4 => 0.47,
        5 => 0.39, 6 => 0.33, 7 => 0.28, 8 => 0.24, 9 => 0.18,
        10 => 0.14, 11 => 0.12, 12 => 0.10,
    ];

    private const CO2_BANDS = [
        ['max' => 120,  'rate' => 0.0000, 'label' => '0%'],
        ['max' => 159,  'rate' => 0.0475, 'label' => '4,75%'],
        ['max' => 199,  'rate' => 0.0975, 'label' => '9,75%'],
        ['max' => null, 'rate' => 0.1475, 'label' => '14,75%'],
    ];

    private const ITP_RATES = [
        'andalucia' => 8.00, 'aragon' => 8.00, 'asturias' => 8.00,
        'cantabria' => 10.00, 'castilla_la_mancha' => 10.00, 'castilla_y_leon' => 8.00,
        'cataluna' => 12.00, 'comunidad_valenciana' => 10.00, 'extremadura' => 10.00,
        'galicia' => 10.00, 'islas_baleares' => 8.00, 'islas_canarias' => 7.00,
        'la_rioja' => 8.00, 'madrid' => 8.00, 'murcia' => 8.00,
        'navarra' => 8.00, 'pais_vasco' => 8.00,
    ];

    private const IVA_RATE_NEW = 21.00;

    private const MIN_IVTM = 25.00;

    private const CATALOG_PREMIUM = 1.30;

    public function calculate(array $data): array
    {
        $input = $this->normalize($data);

        if ($input['purchase_price'] === null) {
            throw new InvalidArgumentException('El precio de compra es obligatorio.');
        }

        $currentYear = (int) date('Y');
        $age = $input['year'] ? max(0, $currentYear - $input['year']) : 5;
        $co2 = $input['co2_emissions'];
        $isNew = $input['is_new'];
        $province = $input['province'];

        $depreciationFactor = $this->depreciationFactor($age);
        $catalogEstimated = round($input['purchase_price'] * self::CATALOG_PREMIUM, 2);
        $fiscalValue = round($catalogEstimated * $depreciationFactor, 2);

        $band = $co2 !== null ? $this->resolveCo2Band((int) $co2) : null;
        $iedmtRate = $band['rate'] ?? 0.0;
        $iedmtAmount = $co2 !== null ? round($fiscalValue * $iedmtRate, 2) : 0.0;

        if ($isNew) {
            $taxType = 'iva';
            $taxRate = self::IVA_RATE_NEW / 100;
            $taxBase = $input['purchase_price'] + $iedmtAmount;
        } else {
            $taxType = 'itp';
            $taxRate = $this->itpRate($province) / 100;
            $taxBase = $input['purchase_price'];
        }
        $taxAmount = round($taxBase * $taxRate, 2);

        $ivtmAmount = $this->estimateIvtm($fiscalValue);

        $homologationRequired = $co2 === null;
        $homologationCost = $homologationRequired ? 450.00 : 0.0;

        $transportCost = $input['transport_cost'] ?? 800.00;

        $totalTaxes = round($iedmtAmount + $taxAmount + $ivtmAmount + $homologationCost, 2);
        $totalLanded = round(
            $input['purchase_price'] + $totalTaxes + $transportCost,
            2
        );

        return [
            'input' => $input,
            'fiscal' => [
                'age_years' => $age,
                'depreciation_factor' => $depreciationFactor,
                'catalog_price_estimated' => $catalogEstimated,
                'fiscal_value' => $fiscalValue,
            ],
            'co2_band' => $band,
            'iedmt' => [
                'rate_percent' => round($iedmtRate * 100, 2),
                'amount' => $iedmtAmount,
            ],
            'tax' => [
                'type' => $taxType,
                'rate_percent' => round($taxRate * 100, 2),
                'base' => $taxBase,
                'amount' => $taxAmount,
            ],
            'ivtm' => ['amount' => $ivtmAmount],
            'homologation' => [
                'required' => $homologationRequired,
                'amount' => $homologationCost,
            ],
            'transport' => ['amount' => $transportCost],
            'summary' => [
                'purchase_price' => $input['purchase_price'],
                'total_taxes' => $totalTaxes,
                'total_landed' => $totalLanded,
            ],
        ];
    }

    public function provinces(): array
    {
        return self::ITP_RATES;
    }

    public function co2Bands(): array
    {
        return self::CO2_BANDS;
    }

    private function normalize(array $data): array
    {
        $purchasePrice = (float) ($data['purchase_price'] ?? 0);
        if ($purchasePrice <= 0) {
            throw new InvalidArgumentException('El precio de compra es obligatorio.');
        }

        $co2 = $data['co2_emissions'] ?? null;
        if ($co2 !== null && $co2 !== '') {
            $co2 = (int) $co2;
        }

        return [
            'brand' => $data['brand'] ?? null,
            'model' => $data['model'] ?? null,
            'year' => isset($data['year']) && $data['year'] !== '' ? (int) $data['year'] : null,
            'purchase_price' => $purchasePrice,
            'co2_emissions' => $co2,
            'is_new' => (bool) ($data['is_new'] ?? false),
            'province' => $data['province'] ?? 'madrid',
            'transport_cost' => isset($data['transport_cost']) ? (float) $data['transport_cost'] : null,
        ];
    }

    private function depreciationFactor(int $age): float
    {
        if ($age <= 0) {
            return self::DEPRECIATION[0];
        }
        if ($age >= 12) {
            return self::DEPRECIATION[12];
        }

        return self::DEPRECIATION[$age];
    }

    private function resolveCo2Band(int $co2): array
    {
        foreach (self::CO2_BANDS as $band) {
            if ($band['max'] === null || $co2 <= $band['max']) {
                return $band;
            }
        }

        return self::CO2_BANDS[array_key_last(self::CO2_BANDS)];
    }

    private function itpRate(string $province): float
    {
        return self::ITP_RATES[$province] ?? 8.00;
    }

    private function estimateIvtm(float $fiscalValue): float
    {
        return max(self::MIN_IVTM, round($fiscalValue * 0.005, 2));
    }
}
