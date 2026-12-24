<?php

namespace App\Modules\VehicleImport\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ParecdiasScraperService
{
    private const BASE_URL = 'https://www.parecdias.com';
    private const CACHE_TTL = 86400;

    public function getMarketPrice(string $brand, string $model, int $year, int $mileage): array
    {
        $cacheKey = 'parecdias_price_' . md5(strtolower($brand . $model . $year . $mileage));

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($brand, $model, $year, $mileage) {
            return $this->doScrape($brand, $model, $year, $mileage);
        });
    }

    private function doScrape(string $brand, string $model, int $year, int $mileage): array
    {
        $url = $this->buildSearchUrl($brand, $model, $year);

        try {
            $response = Http::timeout(30)->get($url);

            if ($response->successful()) {
                return $this->parsePrices($response->body(), $mileage);
            }
        } catch (\Exception $e) {
            // Fallback
        }

        return $this->getDefaultPrice();
    }

    private function buildSearchUrl(string $brand, string $model, int $year): string
    {
        $brandSlug = strtolower($brand);
        $modelSlug = strtolower($model);

        return self::BASE_URL . "/buscador?marca={$brandSlug}&modelo={$modelSlug}&anio={$year}";
    }

    private function parsePrices(string $html, int $mileage): array
    {
        $prices = [];

        // Precio medio
        if (preg_match('/Precio medio.*?(\d+[\d.,]*)\s*€/si', $html, $m)) {
            $prices['avg_price'] = (float) str_replace(['.', ','], ['', '.'], $m[1]);
        }

        // Precio mínimo
        if (preg_match('/Precio mínimo.*?(\d+[\d.,]*)\s*€/si', $html, $m)) {
            $prices['min_price'] = (float) str_replace(['.', ','], ['', '.'], $m[1]);
        }

        // Precio máximo
        if (preg_match('/Precio máximo.*?(\d+[\d.,]*)\s*€/si', $html, $m)) {
            $prices['max_price'] = (float) str_replace(['.', ','], ['', '.'], $m[1]);
        }

        // Rango por año
        if (preg_match('/Rango\s*' . $year . '.*?(\d+[\d.,]*)\s*€.*?(\d+[\d.,]*)\s*€/si', $html, $m)) {
            $prices['year_avg'] = (float) str_replace(['.', ','], ['', '.'], $m[1]);
        }

        return $prices;
    }

    private function getDefaultPrice(): array
    {
        return [
            'avg_price' => null,
            'min_price' => null,
            'max_price' => null,
            'year_avg' => null,
        ];
    }
}
