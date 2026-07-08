<?php

namespace App\Modules\Vehicle\Services;

use Illuminate\Support\Facades\Cache;

class CarDataService
{
    private const NHTSA_BASE_URL = 'https://vpic.nhtsa.dot.gov/api/vehicles';

    private const CACHE_TTL = 86400; // 24 horas

    public function decodeVin(string $vin): ?array
    {
        if (strlen($vin) !== 17) {
            return null;
        }

        $cacheKey = "vin_decode_{$vin}";

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($vin) {
            try {
                $ctx = stream_context_create(['http' => ['timeout' => 10]]);
                $body = @file_get_contents(self::NHTSA_BASE_URL."/DecodeVin/{$vin}?format=json", false, $ctx);
                if (!$body) return null;

                $data = json_decode($body, true);
                $parsed = $this->parseNhtsaResponse($data);

                // Normalizar modelo: NHTSA da nombres raros a veces
                if (!empty($parsed['model'])) {
                    $parsed['model'] = $this->normalizeModelName($parsed['brand'], $parsed['model']);
                }

                if (empty($parsed['model']) && !empty($parsed['brand']) && !empty($parsed['year'])) {
                    $models = $this->getModels($parsed['brand'], $parsed['year']);
                    if (!empty($models)) {
                        $parsed['model'] = $models[0]['name'] ?? '';
                    }
                }

                return $parsed;
            } catch (\Exception $e) {
                return null;
            }
        });
    }

    public function getBrands(): array
    {
        $cacheKey = 'car_brands';

        return Cache::remember($cacheKey, self::CACHE_TTL, function () {
            // NHTSA API primero (194 marcas globales)
            try {
                $ctx = stream_context_create(['http' => ['timeout' => 8]]);
                $body = @file_get_contents(self::NHTSA_BASE_URL.'/GetMakesForVehicleType/car?format=json', false, $ctx);
                if ($body) {
                    $data = json_decode($body, true);
                    $results = $data['Results'] ?? [];
                    if (!empty($results) && isset($results[0]['MakeName'])) {
                        $brands = collect($results)
                            ->filter(fn ($item) => isset($item['MakeName']) && !empty($item['MakeName']))
                            ->map(fn ($item) => [
                                'name' => $item['MakeName'],
                                'id' => $item['MakeId'] ?? 0,
                            ])
                            ->unique('name')
                            ->sortBy('name')
                            ->values()
                            ->all();
                        if (!empty($brands)) return $brands;
                    }
                }
            } catch (\Exception $e) { /* fallback */ }

            // Fallback JSON local
            return $this->loadLocalBrands();
        });
    }

    public function getModels(string $brand, int $year): array
    {
        $cacheKey = "car_models_{$brand}_{$year}";

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($brand, $year) {
            // NHTSA API primero
            try {
                $ctx = stream_context_create(['http' => ['timeout' => 10]]);
                $body = @file_get_contents(
                    self::NHTSA_BASE_URL."/GetModelsForMakeYear/make/{$brand}/modelyear/{$year}?format=json",
                    false, $ctx
                );
                if ($body) {
                    $data = json_decode($body, true);
                    $results = $data['Results'] ?? [];
                    if (!empty($results) && isset($results[0]['Model_Name'])) {
                        $models = collect($results)
                            ->filter(fn ($item) => isset($item['Model_Name']) && !empty($item['Model_Name']))
                            ->map(fn ($item) => [
                                'name' => $item['Model_Name'],
                                'id' => $item['Model_ID'] ?? 0,
                            ])
                            ->unique('name')
                            ->sortBy('name')
                            ->values()
                            ->all();
                        if (!empty($models)) return $models;
                    }
                }
            } catch (\Exception $e) { /* fallback */ }

            // Fallback JSON local
            return $this->loadLocalModels($brand);
        });
    }

    private function loadLocalBrands(): array
    {
        $path = storage_path('app/car-data.json');
        if (!file_exists($path)) {
            return [];
        }
        $json = json_decode(file_get_contents($path), true);
        return $json['brands'] ?? [];
    }

    private function loadLocalModels(string $brand): array
    {
        $path = storage_path('app/car-data.json');
        if (!file_exists($path)) {
            return [];
        }
        $json = json_decode(file_get_contents($path), true);
        $normalizedBrand = $this->normalizeBrandName($brand);
        $models = $json['models'][$normalizedBrand] ?? [];

        // Formato nuevo: objeto con versions/engines
        if (is_array($models) && !array_is_list($models)) {
            $result = [];
            $i = 1;
            foreach ($models as $name => $data) {
                $result[] = [
                    'name' => $name,
                    'id' => $i++,
                    'versions' => $data['versions'] ?? [],
                    'engines' => $data['engines'] ?? [],
                ];
            }
            return $result;
        }

        // Formato legacy: array de strings
        return array_map(fn ($name, $i) => ['name' => $name, 'id' => $i + 1], $models, array_keys($models));
    }

    private function normalizeBrandName(string $brand): string
    {
        $map = [
            'VOLKSWAGEN' => 'Volkswagen',
            'MERCEDES-BENZ' => 'Mercedes-Benz',
            'MERCEDES' => 'Mercedes-Benz',
            'ALFA ROMEO' => 'Alfa Romeo',
            'LAND ROVER' => 'Land Rover',
            'SKODA' => 'Skoda',
            'CITROEN' => 'Citroën',
            'CITROËN' => 'Citroën',
            'OPEL' => 'Opel',
            'PEUGEOT' => 'Peugeot',
            'RENAULT' => 'Renault',
            'NISSAN' => 'Nissan',
            'HYUNDAI' => 'Hyundai',
            'KIA' => 'Kia',
            'TOYOTA' => 'Toyota',
            'HONDA' => 'Honda',
            'MAZDA' => 'Mazda',
            'FORD' => 'Ford',
            'BMW' => 'BMW',
            'AUDI' => 'Audi',
            'SEAT' => 'Seat',
            'CUPRA' => 'Cupra',
            'DACIA' => 'Dacia',
            'VOLVO' => 'Volvo',
            'PORSCHE' => 'Porsche',
            'JEEP' => 'Jeep',
            'FIAT' => 'Fiat',
            'MINI' => 'Mini',
            'SMART' => 'Smart',
            'TESLA' => 'Tesla',
            'SUZUKI' => 'Suzuki',
            'SUBARU' => 'Subaru',
            'MITSUBISHI' => 'Mitsubishi',
            'LEXUS' => 'Lexus',
            'JAGUAR' => 'Jaguar',
            'DS' => 'DS',
        ];

        $upper = strtoupper(trim($brand));
        return $map[$upper] ?? $brand;
    }

    private function normalizeModelName(string $brand, string $model): string
    {
        $brand = strtoupper(trim($brand));
        $model = trim($model);

        // Mapa de correcciones de nombres NHTSA → nombre comercial
        $fixes = [
            'VOLKSWAGEN' => [
                'CABRIOLET' => 'Golf Cabrio',
                'JETTA' => 'Jetta',
                'RABBIT' => 'Golf',
                'BEETLE' => 'Escarabajo',
                'NEW BEETLE' => 'Escarabajo',
                'GOLF GTI' => 'Golf GTI',
                'GOLF R' => 'Golf R',
                'GOLF SPORTSVAN' => 'Golf Sportsvan',
                'TOURAN' => 'Touran',
                'TIGUAN' => 'Tiguan',
                'T-CROSS' => 'T-Cross',
                'T-ROC' => 'T-Roc',
                'PASSAT' => 'Passat',
                'POLO' => 'Polo',
                'UP' => 'Up',
                'SHARAN' => 'Sharan',
                'SCIROCCO' => 'Scirocco',
                'EOS' => 'Eos',
                'CC' => 'Passat CC',
                'PHAETON' => 'Phaeton',
                'BORA' => 'Bora',
                'VENTO' => 'Vento',
                'LUPO' => 'Lupo',
                'FOX' => 'Fox',
                'DERBY' => 'Derby',
                'CORRADO' => 'Corrado',
                'MULTIVAN' => 'Multivan',
                'CADDY' => 'Caddy',
                'CRAFTER' => 'Crafter',
                'AMAROK' => 'Amarok',
                'ID3' => 'ID.3',
                'ID4' => 'ID.4',
                'ID5' => 'ID.5',
                'ID BUZZ' => 'ID. Buzz',
            ],
            'SEAT' => [
                'IBIZA' => 'Ibiza',
                'LEON' => 'Leon',
                'ARONA' => 'Arona',
                'ATECA' => 'Ateca',
                'TARRACO' => 'Tarraco',
                'ALHAMBRA' => 'Alhambra',
                'MII' => 'Mii',
                'TOLEDO' => 'Toledo',
                'CORDOBA' => 'Córdoba',
                'INCA' => 'Inca',
                'TERRA' => 'Terra',
                'MALAGA' => 'Málaga',
            ],
            'BMW' => [
                '1 SERIES' => 'Serie 1',
                '2 SERIES' => 'Serie 2',
                '3 SERIES' => 'Serie 3',
                '4 SERIES' => 'Serie 4',
                '5 SERIES' => 'Serie 5',
                '6 SERIES' => 'Serie 6',
                '7 SERIES' => 'Serie 7',
                'X1' => 'X1',
                'X2' => 'X2',
                'X3' => 'X3',
                'X4' => 'X4',
                'X5' => 'X5',
                'X6' => 'X6',
                'X7' => 'X7',
                'Z3' => 'Z3',
                'Z4' => 'Z4',
                'Z8' => 'Z8',
                'I3' => 'i3',
            ],
            'MERCEDES-BENZ' => [
                'C-CLASS' => 'Clase C',
                'E-CLASS' => 'Clase E',
                'S-CLASS' => 'Clase S',
                'A-CLASS' => 'Clase A',
                'B-CLASS' => 'Clase B',
                'CLA' => 'CLA',
                'GLA' => 'GLA',
                'GLB' => 'GLB',
                'GLC' => 'GLC',
                'GLE' => 'GLE',
                'GLS' => 'GLS',
                'CLS' => 'CLS',
                'SLK' => 'SLK',
                'SL' => 'SL',
                'GT' => 'AMG GT',
            ],
            'AUDI' => [
                'A3' => 'A3',
                'A4' => 'A4',
                'A5' => 'A5',
                'A6' => 'A6',
                'A7' => 'A7',
                'A8' => 'A8',
                'Q2' => 'Q2',
                'Q3' => 'Q3',
                'Q5' => 'Q5',
                'Q7' => 'Q7',
                'Q8' => 'Q8',
                'TT' => 'TT',
                'R8' => 'R8',
                'E-TRON' => 'e-tron',
            ],
        ];

        $upperModel = strtoupper($model);

        if (isset($fixes[$brand][$upperModel])) {
            return $fixes[$brand][$upperModel];
        }

        // Capitalizar primera letra, resto minúscula (pero mantener siglas como ID.)
        $parts = explode(' ', $model);
        $parts = array_map(fn ($p) => strtoupper($p) === $p ? ucfirst(strtolower($p)) : $p, $parts);
        return implode(' ', $parts);
    }

    private function parseNhtsaResponse(array $data): array
    {
        $results = $data['Results'] ?? [];
        $parsed = [];

        foreach ($results as $item) {
            $variable = $item['Variable'] ?? '';
            $value = $item['Value'] ?? '';

            if ($value === '' || $value === null) {
                continue;
            }

            match ($variable) {
                'Make' => $parsed['brand'] = $value,
                'Model' => $parsed['model'] = $value,
                'Model Year' => $parsed['year'] = (int) $value,
                'Engine Model' => $parsed['engine'] = !empty($value) ? $value : ($parsed['engine'] ?? ''),
                'Engine Cylinders' => $parsed['cylinders'] = (int) $value,
                'Displacement (CCM)' => $parsed['engine_cc'] = (int) str_replace(' CC', '', $value),
                'Engine Power (kW)' => $parsed['power_kw'] = (int) $value,
                'Transmission Style' => $parsed['transmission'] = $this->normalizeTransmission($value),
                'Drive Type' => $parsed['drive'] = $this->normalizeDrive($value),
                'Number of Doors' => $parsed['doors'] = (int) $value,
                'Number of Seats' => $parsed['seats'] = (int) $value,
                'Body Class' => $parsed['body_type'] = $value,
                default => null,
            };
        }

        if (isset($parsed['power_kw']) && $parsed['power_kw'] > 0) {
            $parsed['power_hp'] = (int) round($parsed['power_kw'] * 1.341);
        }

        return $parsed;
    }

    private function normalizeTransmission(string $value): string
    {
        return match (true) {
            str_contains(strtolower($value), 'automatic') => 'automatico',
            str_contains(strtolower($value), 'manual') => 'manual',
            str_contains(strtolower($value), 'cvt') => 'cvt',
            default => 'automatico',
        };
    }

    private function normalizeDrive(string $value): string
    {
        return match (true) {
            str_contains(strtolower($value), '4wd') || str_contains(strtolower($value), '4x4') => '4wd',
            str_contains(strtolower($value), 'awd') => 'awd',
            str_contains(strtolower($value), 'rwd') || str_contains(strtolower($value), 'rear') => 'rwd',
            str_contains(strtolower($value), 'fwd') || str_contains(strtolower($value), 'front') => 'fwd',
            default => 'fwd',
        };
    }

    public function getSpanishSpecs(string $brand, string $model, int $year): array
    {
        $cacheKey = "spanish_specs_{$brand}_{$model}_{$year}";

        return Cache::remember($cacheKey, self::CACHE_TTL * 7, function () use ($brand, $model, $year) {
            $specs = $this->fetchFromCo2API($brand, $model, $year);

            if (empty($specs)) {
                $specs = $this->estimateFromFuelType($brand, $model, $year);
            }

            return $specs;
        });
    }

    private function fetchFromCo2API(string $brand, string $model, int $year): array
    {
        try {
            $url = "https://data.gov.uk/resource/gbem-sqj7.json?"
                .http_build_query(['manufacturer' => $brand, 'model' => $model, 'year' => $year]);
            $ctx = stream_context_create(['http' => ['timeout' => 5, 'method' => 'GET']]);
            $body = @file_get_contents($url, false, $ctx);
            if (!$body) return [];

            $data = collect(json_decode($body, true))->first();
            if (!$data) return [];

            return [
                'emissions_co2' => (float) ($data['emissions_co2'] ?? 0),
                'official_consumption' => (float) ($data['combined_metric_combined'] ?? 0),
                'eco_label' => $this->calculateEcoLabel((float) ($data['emissions_co2'] ?? 0), $data['fuel_type'] ?? ''),
            ];
        } catch (\Exception $e) {
            return [];
        }
    }

    private function estimateFromFuelType(string $brand, string $model, int $year): array
    {
        return [
            'emissions_co2' => $this->estimateCo2ByYear($year),
            'official_consumption' => $this->estimateConsumptionByYear($year),
            'eco_label' => $this->estimateEcoLabelByYear($year),
        ];
    }

    private function estimateCo2ByYear(int $year): float
    {
        $base = 2024;
        $modernValue = 120.0;

        if ($year >= $base) {
            return $modernValue;
        }

        $diff = $base - $year;
        $increment = $diff * 2.5;

        return min($modernValue + $increment, 250.0);
    }

    private function estimateConsumptionByYear(int $year): float
    {
        $base = 2024;
        $modernValue = 5.5;

        if ($year >= $base) {
            return $modernValue;
        }

        $diff = $base - $year;
        $increment = $diff * 0.1;

        return min($modernValue + $increment, 12.0);
    }

    private function estimateEcoLabelByYear(int $year): string
    {
        $co2 = $this->estimateCo2ByYear($year);

        if ($co2 <= 50) {
            return 'Zero';
        }

        if ($co2 <= 100) {
            return 'ECO';
        }

        if ($co2 <= 150) {
            return 'C';
        }

        return 'B';
    }

    private function calculateEcoLabel(float $co2, string $fuelType): string
    {
        if ($co2 <= 0) {
            return null;
        }

        $fuelLower = strtolower($fuelType);

        $isElectric = str_contains($fuelLower, 'electric') || str_contains($fuelLower, 'ev') || str_contains($fuelLower, 'battery');
        $isHybrid = str_contains($fuelLower, 'hybrid') || str_contains($fuelLower, 'plug-in');
        $isGas = str_contains($fuelLower, 'gas') || str_contains($fuelLower, 'lpg') || str_contains($fuelLower, 'cng');

        if ($isElectric && $co2 <= 0) {
            return 'Zero';
        }

        if ($isElectric || ($isHybrid && $co2 <= 50)) {
            return 'ECO';
        }

        if ($co2 <= 100 || ($isHybrid && $co2 <= 120)) {
            return 'C';
        }

        if ($co2 <= 150) {
            return 'B';
        }

        return 'B';
    }
}
