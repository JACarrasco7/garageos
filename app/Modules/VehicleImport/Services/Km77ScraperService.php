<?php

namespace App\Modules\VehicleImport\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class Km77ScraperService
{
    private const BASE_URL = 'https://www.km77.com';
    private const CACHE_TTL = 86400;

    public function scrapeTechnicalSpecs(string $brand, string $model, ?string $generation = null): array
    {
        $cacheKey = 'km77_specs_' . md5(strtolower($brand . $model . $generation));

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($brand, $model, $generation) {
            return $this->doScrape($brand, $model, $generation);
        });
    }

    private function doScrape(string $brand, string $model, ?string $generation): array
    {
        $url = $this->buildUrl($brand, $model, $generation);

        try {
            $response = Http::timeout(30)->get($url);

            if ($response->successful()) {
                return $this->parseSpecs($response->body());
            }
        } catch (\Exception $e) {
            // Fallback a datos estáticos
        }

        return $this->getDefaultSpecs($brand, $model);
    }

    private function buildUrl(string $brand, string $model, ?string $generation): string
    {
        $brandSlug = strtolower($brand);
        $modelSlug = strtolower($model);

        if ($generation) {
            $genSlug = strtolower(str_replace(['Mk', 'B'], ['golf-', 'passat-'], $generation));
            return self::BASE_URL . "/{$brandSlug}/{$modelSlug}/{$genSlug}/ficha-tecnica.html";
        }

        return self::BASE_URL . "/{$brandSlug}/{$modelSlug}/ficha-tecnica.html";
    }

    private function parseSpecs(string $html): array
    {
        $specs = [];

        // Torque (Nm)
        if (preg_match('/Par motor.*?(\d+)\s*Nm/si', $html, $m)) {
            $specs['torque_nm'] = (int) $m[1];
        }

        // Transmission
        if (preg_match('/Cambio.*?([A-Z][a-z]+)/si', $html, $m)) {
            $specs['transmission'] = $this->normalizeTransmission($m[1]);
        }

        // Drive type
        if (preg_match('/Tracción.*?([A-Z][a-z]+)/si', $html, $m)) {
            $specs['drive_type'] = $this->normalizeDrive($m[1]);
        }

        // Doors
        if (preg_match('/Puertas.*?(\d+)/si', $html, $m)) {
            $specs['doors'] = (int) $m[1];
        }

        // Seats
        if (preg_match('/Plazas.*?(\d+)/si', $html, $m)) {
            $specs['seats'] = (int) $m[1];
        }

        // Dimensions
        if (preg_match('/Longitud.*?(\d+)\s*mm/si', $html, $m)) {
            $specs['length_mm'] = (int) $m[1];
        }
        if (preg_match('/Anchura.*?(\d+)\s*mm/si', $html, $m)) {
            $specs['width_mm'] = (int) $m[1];
        }
        if (preg_match('/Altura.*?(\d+)\s*mm/si', $html, $m)) {
            $specs['height_mm'] = (int) $m[1];
        }

        return $specs;
    }

    private function normalizeTransmission(string $value): string
    {
        $map = [
            'Manual' => 'manual',
            'Automático' => 'automatic',
            'DSG' => 'dsg',
            'Tiptronic' => 'automatic',
        ];

        return $map[$value] ?? 'unknown';
    }

    private function normalizeDrive(string $value): string
    {
        $map = [
            'Delantera' => 'fwd',
            'Trasera' => 'rwd',
            'Total' => 'awd',
            'Integral' => 'awd',
        ];

        return $map[$value] ?? 'unknown';
    }

    private function getDefaultSpecs(string $brand, string $model): array
    {
        return [
            'torque_nm' => null,
            'transmission' => 'unknown',
            'drive_type' => 'unknown',
            'doors' => null,
            'seats' => null,
            'length_mm' => null,
            'width_mm' => null,
            'height_mm' => null,
        ];
    }
}
