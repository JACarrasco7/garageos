<?php

namespace App\Modules\VehicleImport\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class MobileDeScraperService
{
    private const BASE_URL = 'https://www.mobile.de';

    private const AUTOSCOUT24_BASE = 'https://www.autoscout24.es';

    private const SCRAPER_API_URL = 'https://api.scraperapi.com/';

    private const SCRAPER_API_KEY = 'f23989d39ebf51d62b262e896704c0f3';

    private const CACHE_TTL = 86400; // 24 horas

    private const USER_AGENTS = [
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120.0 Safari/537.36',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/119.0 Safari/537.36',
        'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/121.0 Safari/537.36',
    ];

    /**
     * Extrae datos de vehículo desde URL de Mobile.de.
     *
     * @param  string  $url  URL completa o ID
     * @return array<string, mixed>
     */
    public function scrape(string $url): array
    {
        $normalizedUrl = $this->normalizeUrl($url);
        $cacheKey = 'mobile_de_scrape_'.md5($normalizedUrl);

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($normalizedUrl) {
            return $this->doScrape($normalizedUrl);
        });
    }

    private function normalizeUrl(string $url): string
    {
        // AutoScout24
        if (str_contains($url, 'autoscout24')) {
            return $url;
        }

        // Mobile.de ID numérico
        if (preg_match('/\/(\d+)\.html/', $url, $matches)) {
            return self::BASE_URL.'/'.$matches[1].'.html';
        }

        if (! str_starts_with($url, 'http')) {
            throw new InvalidArgumentException('URL inválida. Usa Mobile.de o AutoScout24.');
        }

        return $url;
    }

    private function doScrape(string $url): array
    {
        // AutoScout24 tiene estructura diferente
        if (str_contains($url, 'autoscout24')) {
            return $this->scrapeAutoScout24($url);
        }

        return $this->scrapeMobileDe($url);
    }

    private function scrapeMobileDe(string $url): array
    {
        $strategies = [
            ['render' => 'false', 'premium' => 'false', 'timeout' => 15, 'label' => 'Fast'],
            ['render' => 'true', 'premium' => 'false', 'timeout' => 30, 'label' => 'Standard'],
            ['render' => 'true', 'premium' => 'true', 'timeout' => 60, 'label' => 'Premium'],
        ];

        $lastException = null;

        foreach ($strategies as $strategy) {
            try {
                $response = Http::timeout($strategy['timeout'])->get(self::SCRAPER_API_URL, [
                    'api_key' => self::SCRAPER_API_KEY,
                    'url' => $url,
                    'render' => $strategy['render'],
                    'premium' => $strategy['premium'],
                ]);

                if ($response->successful()) {
                    $html = $response->body();
                    $data = $this->parseHtml($html, $url);
                    $data['source_url'] = $url;
                    $data['scraped_at'] = now()->toISOString();
                    $data['scrape_strategy'] = $strategy['label'];

                    return $data;
                }
            } catch (\Exception $e) {
                $lastException = $e;
            }
        }

        throw new InvalidArgumentException(
            $lastException
                ? 'Mobile.de no respondió a ninguna estrategia de scraping: '.$lastException->getMessage()
                : 'No se pudo cargar el anuncio tras intentar múltiples estrategias.'
        );
    }

    private function scrapeAutoScout24(string $url): array
    {
        $response = Http::timeout(15)->retry(2, 1000)->withHeaders([
            'User-Agent' => self::USER_AGENTS[array_rand(self::USER_AGENTS)],
            'Accept' => 'text/html,application/xhtml+xml',
            'Accept-Language' => 'es-ES,es;q=0.9',
        ])->get($url);

        if ($response->failed()) {
            throw new InvalidArgumentException('No se pudo cargar el anuncio de AutoScout24.');
        }

        $html = $response->body();
        $data = $this->parseAutoScout24($html, $url);
        $data['source_url'] = $url;
        $data['scraped_at'] = now()->toISOString();

        return $data;
    }

    private function parseHtml(string $html, string $url): array
    {
        $data = [
            'brand' => null,
            'model' => null,
            'title' => null,
            'price_eur' => null,
            'year' => null,
            'mileage_km' => null,
            'co2_emissions' => null,
            'fuel_type' => null,
            'power_kw' => null,
            'engine_cc' => null,
            'transmission' => null,
            'seller_type' => null,
            'location' => null,
            'images' => [],
        ];

        // Intentar múltiples scripts JSON-LD (puede haber varios en la página)
        if (preg_match_all('/<script[^>]*type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/s', $html, $matches)) {
            foreach ($matches[1] as $jsonString) {
                $json = json_decode($jsonString, true);
                if (! is_array($json)) {
                    continue;
                }

                // Verificar si tiene datos de vehículo (múltiples tipos posibles)
                $type = $json['@type'] ?? '';
                $hasVehicleData = isset($json['brand']) || isset($json['offers']) || isset($json['vehicleModelDate']) ||
                    str_contains(strtolower((string) $type), 'car') || str_contains(strtolower((string) $type), 'vehicle');
                if ($hasVehicleData) {
                    return $this->parseJsonLd($json, $data);
                }
            }
        }

        return $this->parseHtmlFallback($html, $data);
    }

    private function parseJsonLd(array $json, array $data): array
    {
        if (isset($json['brand'])) {
            $data['brand'] = is_string($json['brand']) ? $json['brand'] : ($json['brand']['name'] ?? null);
        }
        if (isset($json['model'])) {
            $data['model'] = $json['model'];
        }
        if (isset($json['name'])) {
            $data['title'] = $json['name'];
        }

        if (isset($json['offers']['price'])) {
            $data['price_eur'] = (float) $json['offers']['price'];
        } elseif (isset($json['price'])) {
            $data['price_eur'] = (float) $json['price'];
        }

        if (isset($json['vehicleModelDate'])) {
            $data['year'] = (int) substr($json['vehicleModelDate'], 0, 4);
        }

        if (isset($json['mileageFromOdometer'])) {
            $data['mileage_km'] = (int) $json['mileageFromOdometer'];
        }

        if (isset($json['emissionsCO2'])) {
            $data['co2_emissions'] = (int) $json['emissionsCO2'];
        }

        if (isset($json['fuelType'])) {
            $data['fuel_type'] = $this->normalizeFuel($json['fuelType']);
        }

        if (isset($json['vehicleEngine'])) {
            $engine = $json['vehicleEngine'];
            if (isset($engine['enginePower'])) {
                $power = $engine['enginePower'];
                if (isset($power['value'])) {
                    $data['power_kw'] = (float) $power['value'];
                } elseif (isset($power['name'])) {
                    preg_match('/(\d+(?:[.,]\d+)?)\s*(kW|PS)/i', $power['name'], $m);
                    if ($m) {
                        $val = (float) str_replace(',', '.', $m[1]);
                        $data['power_kw'] = strtolower($m[2]) === 'ps' ? $val * 0.7355 : $val;
                    }
                }
            }
            if (isset($engine['engineDisplacement'])) {
                $data['engine_cc'] = (int) $engine['engineDisplacement'];
            }
        }

        if (isset($json['vehicleTransmission'])) {
            $data['transmission'] = $this->normalizeTransmission($json['vehicleTransmission']);
        }

        if (isset($json['seller'])) {
            $seller = $json['seller'];
            $data['seller_type'] = str_contains(strtolower($seller['@type'] ?? ''), 'dealer') ? 'dealer' : 'private';
        }

        if (isset($json['offers']['seller'])) {
            $data['seller_type'] = str_contains(strtolower($json['offers']['seller']['@type'] ?? ''), 'dealer') ? 'dealer' : 'private';
        }

        if (isset($json['offers']['availableAtOrFrom']['address'])) {
            $addr = $json['offers']['availableAtOrFrom']['address'];
            $parts = array_filter([$addr['addressLocality'] ?? null, $addr['addressRegion'] ?? null]);
            $data['location'] = implode(', ', $parts);
        }

        if (isset($json['image'])) {
            $images = (array) $json['image'];
            $data['images'] = array_map(fn ($i) => $i['url'] ?? $i, $images);
        }

        return $this->fillModelFromTitle($data);
    }

    private function parseHtmlFallback(string $html, array $data): array
    {
        $patterns = [
            'title' => '/<h1[^>]*class="[^"]*vehicle-header[^"]*"[^>]*>(.*?)<\/h1>/s',
            'price' => '/<span[^>]*class="[^"]*price-block[^"]*"[^>]*>([\d.,]+)\s*€/i',
            'year' => '/(?:First registration|Erstzulassung|Primera matriculación|1er Reg\.|Año)[^:]*:\s*(\d{4})/i',
            'mileage' => '/(?:Mileage|Kilometerstand|Kilometraje)[^:]*:\s*([\d.]+)\s*km/i',
            'co2' => '/(?:CO₂? emissions?|CO₂?-Emission|CO₂|Emissions CO₂)[^:]*:\s*(\d+)\s*g/i',
            'power' => '/(?:Power|Leistung|Potencia)[^:]*:\s*(\d+(?:[.,]\d+)?)\s*(kW|CV|PS)/i',
            'engine' => '/(?:Engine displacement|Hubraum|Motor|Cilindrada)[^:]*:\s*(\d+)\s*cc?m/i',
            'fuel' => '/(?:Fuel|Kraftstoff|Combustible)[^:]*:\s*([^<\n]+)/i',
            'transmission' => '/(?:Transmission|Getriebe|Cambio|Transmisión)[^:]*:\s*([^<\n]+)/i',
            'location' => '/(?:Location|Standort|Ubicación)[^:]*:\s*([^<\n]+)/i',
        ];

        foreach ($patterns as $key => $pattern) {
            if (preg_match($pattern, $html, $matches)) {
                $val = trim(strip_tags($matches[1] ?? ''));

                if ($key === 'price') {
                    $data['price_eur'] = (float) str_replace(['.', ','], ['', '.'], $val);
                } elseif ($key === 'year') {
                    $data['year'] = (int) $val;
                } elseif ($key === 'mileage') {
                    $data['mileage_km'] = (int) str_replace(['.', ','], '', $val);
                } elseif ($key === 'co2') {
                    $data['co2_emissions'] = (int) $val;
                } elseif ($key === 'power') {
                    preg_match('/(\d+(?:[.,]\d+)?)\s*(kW|PS)/i', $val, $m);
                    if ($m) {
                        $num = (float) str_replace(',', '.', $m[1]);
                        $data['power_kw'] = strtolower($m[2]) === 'ps' ? $num * 0.7355 : $num;
                    }
                } elseif ($key === 'engine') {
                    $data['engine_cc'] = (int) str_replace([' ', '.'], '', $val);
                } elseif ($key === 'fuel') {
                    $data['fuel_type'] = $this->normalizeFuel($val);
                } elseif ($key === 'transmission') {
                    $data['transmission'] = $this->normalizeTransmission($val);
                } elseif ($key === 'title') {
                    $data['title'] = $val;
                } elseif ($key === 'location') {
                    $data['location'] = $val;
                }
            }
        }

        return $this->fillModelFromTitle($data);
    }

    private function fillModelFromTitle(array $data): array
    {
        if ($data['brand'] && $data['title'] && ! $data['model']) {
            $brand = preg_quote($data['brand'], '/');
            $title = $data['title'];
            if (preg_match("/{$brand}\s+([^\s,\/]+)/i", $title, $matches)) {
                $data['model'] = trim($matches[1]);
            }
        }

        return $data;
    }

    private function parseAutoScout24(string $html, string $url): array
    {
        $data = [
            'brand' => null,
            'model' => null,
            'title' => null,
            'price_eur' => null,
            'year' => null,
            'mileage_km' => null,
            'co2_emissions' => null,
            'fuel_type' => null,
            'power_kw' => null,
            'engine_cc' => null,
            'transmission' => null,
            'seller_type' => null,
            'location' => null,
            'images' => [],
        ];

        // AutoScout24 usa JSON-LD también
        if (preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches)) {
            $json = json_decode($matches[1], true);
            if (isset($json['@type'])) {
                return $this->parseAutoScout24JsonLd($json, $data);
            }
        }

        return $this->parseAutoScout24Html($html, $data);
    }

    private function parseAutoScout24JsonLd(array $json, array $data): array
    {
        if (isset($json['brand'])) {
            $data['brand'] = is_string($json['brand']) ? $json['brand'] : ($json['brand']['name'] ?? null);
        }
        if (isset($json['model'])) {
            $data['model'] = $json['model'];
        }
        if (isset($json['offers']['price'])) {
            $data['price_eur'] = (float) $json['offers']['price'];
        }
        if (isset($json['vehicleModelDate'])) {
            $data['year'] = (int) substr($json['vehicleModelDate'], 0, 4);
        }
        if (isset($json['mileageFromOdometer'])) {
            $data['mileage_km'] = (int) $json['mileageFromOdometer'];
        }
        if (isset($json['fuelType'])) {
            $data['fuel_type'] = $this->normalizeFuel($json['fuelType']);
        }
        if (isset($json['vehicleEngine'])) {
            $engine = $json['vehicleEngine'];
            if (isset($engine['enginePower']['value'])) {
                $data['power_kw'] = (float) $engine['enginePower']['value'];
            }
            if (isset($engine['engineDisplacement'])) {
                $data['engine_cc'] = (int) $engine['engineDisplacement'];
            }
        }
        if (isset($json['vehicleTransmission'])) {
            $data['transmission'] = $this->normalizeTransmission($json['vehicleTransmission']);
        }

        return $data;
    }

    private function parseAutoScout24Html(string $html, array $data): array
    {
        $patterns = [
            'price' => '/(?:Precio|Price)[^:]*[:\\s]*([\\d.,]+)\\s*€/i',
            'year' => '/(?:Año|Year|Matriculació)[^:]*[:\\s]*(\\d{4})/i',
            'mileage' => '/(?:Kil\\u00f3metros|Mileage|Quilometrage)[^:]*[:\\s]*([\\d.]+)\\s*km/i',
            'co2' => '/(?:CO₂|Emisiones)[^:]*[:\\s]*(\\d+)\\s*g/i',
            'power' => '/(?:Potencia|Power)[^:]*[:\\s]*(\\d+(?:[.,]\\d+)?)\\s*CV/i',
            'engine' => '/(?:Motor|Engine)[^:]*[:\\s]*(\\d+)\\s*cc/i',
            'fuel' => '/(?:Combustible|Fuel)[^:]*[:\\s]*([^<\\n]+)/i',
            'transmission' => '/(?:Cambio|Transmission)[^:]*[:\\s]*([^<\\n]+)/i',
        ];

        foreach ($patterns as $key => $pattern) {
            if (preg_match($pattern, $html, $matches)) {
                $val = trim(strip_tags($matches[1] ?? ''));

                if ($key === 'price') {
                    $data['price_eur'] = (float) str_replace(['.', ','], ['', '.'], $val);
                } elseif ($key === 'year') {
                    $data['year'] = (int) $val;
                } elseif ($key === 'mileage') {
                    $data['mileage_km'] = (int) str_replace(['.', ','], '', $val);
                } elseif ($key === 'co2') {
                    $data['co2_emissions'] = (int) $val;
                } elseif ($key === 'power') {
                    $data['power_kw'] = (float) $val * 0.7355; // CV a kW
                } elseif ($key === 'engine') {
                    $data['engine_cc'] = (int) $val;
                } elseif ($key === 'fuel') {
                    $data['fuel_type'] = $this->normalizeFuel($val);
                } elseif ($key === 'transmission') {
                    $data['transmission'] = $this->normalizeTransmission($val);
                }
            }
        }

        return $data;
    }

    private function normalizeFuel(string $fuel): string
    {
        $fuel = strtolower($fuel);

        return match (true) {
            str_contains($fuel, 'benzin') || str_contains($fuel, 'petrol') => 'gasoline',
            str_contains($fuel, 'diesel') => 'diesel',
            str_contains($fuel, 'elektro') || str_contains($fuel, 'electric') => 'electric',
            str_contains($fuel, 'hybrid') => 'hybrid',
            str_contains($fuel, 'autogas') || str_contains($fuel, 'lpg') => 'lpg',
            str_contains($fuel, 'erdgas') || str_contains($fuel, 'cng') => 'cng',
            default => 'other',
        };
    }

    private function normalizeTransmission(string $trans): string
    {
        $trans = strtolower($trans);

        return match (true) {
            str_contains($trans, 'automatik') || str_contains($trans, 'automatic') => 'automatic',
            str_contains($trans, 'manuell') || str_contains($trans, 'manual') => 'manual',
            default => 'unknown',
        };
    }
}
