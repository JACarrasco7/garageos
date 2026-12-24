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

    private const FIXED_COSTS = [
        'matricula_fisica' => 95.00,
        'placas_transporte' => 30.00,
        'itv_previa' => 50.00,
        'informe_dgt' => 8.00,
        'cambio_titularidad' => 55.00,
        'tasa_dgt_matriculacion' => 97.50,
        'seguro_tramitacion_min' => 220.00,
        'seguro_tramitacion_pct' => 0.012,
    ];

    private const GESTORIA_COSTS = [
        'andalucia' => 180.00, 'aragon' => 220.00, 'asturias' => 200.00,
        'cantabria' => 240.00, 'castilla_la_mancha' => 180.00, 'castilla_y_leon' => 190.00,
        'cataluna' => 280.00, 'comunidad_valenciana' => 210.00, 'extremadura' => 170.00,
        'galicia' => 220.00, 'islas_baleares' => 260.00, 'islas_canarias' => 300.00,
        'la_rioja' => 200.00, 'madrid' => 250.00, 'murcia' => 190.00,
        'navarra' => 240.00, 'pais_vasco' => 260.00,
    ];

    private const TRANSPORT_DISTANCE_KM = [
        'irun' => 940, 'barcelona' => 1300, 'valencia' => 1500,
        'madrid' => 1600, 'sevilla' => 1850, 'malaga' => 1900,
        'murcia' => 1700, 'bilbao' => 1150, 'zaragoza' => 1250,
    ];

    private const TRANSPORT_SELF = [
        'fuel_per_km' => 0.12,
        'tolls_one_way' => 180.00,
        'wear_and_tear' => 50.00,
    ];

    private const TRANSPORT_TRUCK = [
        'base_fee' => 350.00,
        'per_km' => 0.85,
        'insurance_pct' => 0.01,
    ];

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
        $locality = $input['locality'];
        $origin = $input['origin_location'];
        $transportMode = $input['transport_mode'];
        $transportKm = $input['transport_km'] ?? $this->defaultDistance($origin);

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

        $transport = $this->estimateTransport($transportMode, $transportKm, $origin, $locality);
        $transportCost = $transport['amount'];

        $gestoriaCost = $this->gestoriaCost($province);
        $matricula = self::FIXED_COSTS['matricula_fisica'];
        $placas = self::FIXED_COSTS['placas_transporte'];
        $itvPrevia = $homologationRequired ? self::FIXED_COSTS['itv_previa'] : 0.0;
        $informeDgt = self::FIXED_COSTS['informe_dgt'];
        $tasaDgt = self::FIXED_COSTS['tasa_dgt_matriculacion'];
        $cambioTitularidad = self::FIXED_COSTS['cambio_titularidad'];

        $seguroBase = self::FIXED_COSTS['seguro_tramitacion_min'];
        $seguroPct = $input['purchase_price'] * self::FIXED_COSTS['seguro_tramitacion_pct'];
        $seguro = round(max($seguroBase, $seguroPct), 2);

        $totalFixed = round(
            $gestoriaCost + $matricula + $placas + $itvPrevia + $informeDgt + $tasaDgt + $cambioTitularidad,
            2
        );
        $totalTaxes = round($iedmtAmount + $taxAmount + $ivtmAmount + $homologationCost, 2);
        $totalLanded = round(
            $input['purchase_price'] + $totalTaxes + $totalFixed + $seguro + $transportCost,
            2
        );

        $homologationDays = $homologationRequired ? 21 : 0;
        $matriculationDays = 14 + ($locality ? 3 : 0);
        $estimatedDays = $homologationDays + $matriculationDays;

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
            'fixed_costs' => [
                'gestoria' => $gestoriaCost,
                'matricula_fisica' => $matricula,
                'placas_transporte' => $placas,
                'itv_previa' => $itvPrevia,
                'informe_dgt' => $informeDgt,
                'tasa_dgt_matriculacion' => $tasaDgt,
                'cambio_titularidad' => $cambioTitularidad,
                'subtotal' => $totalFixed,
            ],
            'seguro' => ['amount' => $seguro],
            'transport' => $transport + [
                'mode' => $transportMode,
                'distance_km' => $transportKm,
            ],
            'summary' => [
                'purchase_price' => $input['purchase_price'],
                'total_taxes' => $totalTaxes,
                'total_fixed' => $totalFixed,
                'total_seguro' => $seguro,
                'total_transport' => $transportCost,
                'total_landed' => $totalLanded,
                'estimated_days' => $estimatedDays,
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

    public function gestoriaByProvince(): array
    {
        return self::GESTORIA_COSTS;
    }

    public function transportPresets(): array
    {
        return [
            'origins' => array_keys(self::TRANSPORT_DISTANCE_KM),
            'distances' => self::TRANSPORT_DISTANCE_KM,
            'modes' => ['self', 'truck'],
        ];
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
            'locality' => $data['locality'] ?? null,
            'origin_location' => $data['origin_location'] ?? null,
            'transport_mode' => $data['transport_mode'] ?? 'truck',
            'transport_km' => isset($data['transport_km']) && $data['transport_km'] !== ''
                ? (int) $data['transport_km']
                : null,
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

    private function gestoriaCost(string $province): float
    {
        return self::GESTORIA_COSTS[$province] ?? 200.00;
    }

    private function defaultDistance(?string $origin): int
    {
        if ($origin && isset(self::TRANSPORT_DISTANCE_KM[$origin])) {
            return self::TRANSPORT_DISTANCE_KM[$origin];
        }

        return 1500;
    }

    private function estimateTransport(string $mode, int $km, ?string $origin, ?string $locality): array
    {
        if ($mode === 'self') {
            $fuel = round($km * self::TRANSPORT_SELF['fuel_per_km'] * 2, 2);
            $tolls = round(self::TRANSPORT_SELF['tolls_one_way'] * 1.5, 2);
            $amount = round($fuel + $tolls + self::TRANSPORT_SELF['wear_and_tear'], 2);

            return [
                'amount' => $amount,
                'fuel' => $fuel,
                'tolls' => $tolls,
                'wear_and_tear' => self::TRANSPORT_SELF['wear_and_tear'],
                'note' => 'Vehículo conducido personalmente. Combustible + peajes + desgaste estimado.',
            ];
        }

        $base = self::TRANSPORT_TRUCK['base_fee'];
        $kmCost = $km * self::TRANSPORT_TRUCK['per_km'];
        $insurance = round($km * self::TRANSPORT_TRUCK['insurance_pct'], 2);
        $amount = round($base + $kmCost + $insurance, 2);

        return [
            'amount' => $amount,
            'base_fee' => $base,
            'km_cost' => round($kmCost, 2),
            'insurance' => $insurance,
            'note' => 'Transporte en camión portavehículos. Incluye seguro de carga.',
        ];
    }
}
