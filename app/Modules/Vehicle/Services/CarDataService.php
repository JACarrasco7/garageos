<?php

namespace App\Modules\Vehicle\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class CarDataService
{
    private const NHTSA_BASE_URL = 'https://vpic.nhtsa.dot.gov/api/vehicles';

    private const CACHE_TTL = 86400; // 24 horas

    private const BRAND_ALIASES = ['mercedes' => 'Mercedes-Benz', 'vw' => 'Volkswagen', 'land-rover' => 'Land Rover'];

    private ?array $catalog = null;

    public function decodeVin(string $vin): ?array
    {
        if (strlen($vin) !== 17) {
            return null;
        }

        $cacheKey = "vin_decode_v2_{$vin}";

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($vin) {
            try {
                $ctx = stream_context_create(['http' => ['timeout' => 10]]);
                $body = @file_get_contents(self::NHTSA_BASE_URL."/DecodeVin/{$vin}?format=json", false, $ctx);
                if (! $body) {
                    return null;
                }

                $data = json_decode($body, true);
                $parsed = $this->parseNhtsaResponse($data);

                // El bastidor solo identifica bien la marca: si no trae modelo, lo escribe el usuario.
                if (empty($parsed['brand'])) {
                    return null;
                }

                $brand = $parsed['brand'];
                $parsed['brand'] = $this->normalizeBrandName($brand);

                if (! empty($parsed['model'])) {
                    $parsed['model'] = $this->normalizeModelName($brand, $parsed['model']);
                }

                return $parsed;
            } catch (\Exception $e) {
                return null;
            }
        });
    }

    public function getBrands(): array
    {
        return $this->catalog()['brands'] ?? [];
    }

    /**
     * Modelos conocidos de una marca. Son sugerencias: el usuario puede escribir otro.
     */
    public function getModels(string $brand): array
    {
        $models = $this->catalog()['models'][$this->normalizeBrandName($brand)] ?? [];

        return array_map(fn ($name, $index) => [
            'name' => (string) $name,
            'id' => $index + 1,
            'versions' => $models[$name]['versions'] ?? [],
            'engines' => $models[$name]['engines'] ?? [],
        ], array_keys($models), array_keys(array_keys($models)));
    }

    public function getVersions(string $brand, string $model): array
    {
        $versions = collect($this->getModels($brand))->firstWhere('name', $model)['versions'] ?? [];

        return array_map(fn ($name, $index) => ['name' => $name, 'id' => $index + 1], $versions, array_keys($versions));
    }

    private function catalog(): array
    {
        $path = storage_path('app/car-data.json');

        return $this->catalog ??= is_file($path) ? json_decode(file_get_contents($path), true) ?? [] : [];
    }

    /**
     * Nombre de la marca tal como está en el catálogo, sin importar mayúsculas ni acentos.
     */
    private function normalizeBrandName(string $brand): string
    {
        $key = fn (string $name) => Str::of($name)->ascii()->lower()->trim()->value();
        $wanted = self::BRAND_ALIASES[$key($brand)] ?? $brand;

        return collect($this->getBrands())->pluck('name')->first(fn ($name) => $key($name) === $key($wanted), trim($brand));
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
                'Engine Model' => $parsed['engine'] = ! empty($value) ? $value : ($parsed['engine'] ?? ''),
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
}
