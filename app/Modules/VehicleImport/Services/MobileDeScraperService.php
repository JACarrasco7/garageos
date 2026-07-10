<?php

namespace App\Modules\VehicleImport\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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
        Log::info('[MobileDeScraperService] scrape() called', ['url' => $url]);
        $normalizedUrl = $this->normalizeUrl($url);
        $cacheKey = 'mobile_de_scrape_'.md5($normalizedUrl);

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($normalizedUrl) {
            Log::info('[MobileDeScraperService] Cache miss, performing scrape', ['url' => $normalizedUrl]);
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
        Log::info('[MobileDeScraperService] scrapeMobileDe() started', ['url' => $url]);
        $strategies = [
            ['render' => 'false', 'premium' => 'false', 'timeout' => 15, 'label' => 'Fast'],
            ['render' => 'true', 'premium' => 'false', 'timeout' => 30, 'label' => 'Standard'],
            ['render' => 'true', 'premium' => 'true', 'timeout' => 60, 'label' => 'Premium'],
        ];

        $lastException = null;

        foreach ($strategies as $strategy) {
            try {
                Log::info('[MobileDeScraperService] Trying strategy', [
                    'strategy' => $strategy['label'],
                    'render' => $strategy['render'],
                    'premium' => $strategy['premium']
                ]);

                $response = Http::timeout($strategy['timeout'])->get(self::SCRAPER_API_URL, [
                    'api_key' => self::SCRAPER_API_KEY,
                    'url' => $url,
                    'render' => $strategy['render'],
                    'premium' => $strategy['premium'],
                ]);

                if (! $response->successful()) {
                    Log::warning('[MobileDeScraperService] Strategy request failed', [
                        'strategy' => $strategy['label'],
                        'status' => $response->status()
                    ]);
                    continue;
                }

                $html = $response->body();

                // Detectar HTML sin datos de vehículo (SSR sin contenido útil)
                if (! str_contains($html, '<html') && ! str_contains($html, '<body')) {
                    Log::warning('[MobileDeScraperService] Response is not valid HTML', [
                        'strategy' => $strategy['label'],
                        'body_preview' => substr($html, 0, 200)
                    ]);
                    throw new \RuntimeException('Respuesta sin HTML válido');
                }

                $data = $this->parseHtml($html, $url);
                $data['source_url'] = $url;
                $data['scraped_at'] = now()->toISOString();
                $data['scrape_strategy'] = $strategy['label'];

                // Si tras parsear no hay datos útiles, saltar a siguiente estrategia
                if ($data['price_eur'] === null && $data['brand'] === null && $data['year'] === null) {
                    Log::warning('[MobileDeScraperService] Strategy returned empty data', [
                        'strategy' => $strategy['label'],
                        'parsed_data' => $data
                    ]);
                    throw new \RuntimeException('HTML sin datos de vehículo detectables');
                }

                Log::info('[MobileDeScraperService] Strategy successful', [
                    'strategy' => $strategy['label'],
                    'price' => $data['price_eur']
                ]);
                return $data;
            } catch (\Exception $e) {
                $lastException = $e;
            }
        }

        throw new InvalidArgumentException(
            $lastException
                ? (Log::error('[MobileDeScraperService] All strategies failed', ['error' => $lastException->getMessage()]) ?? 'Mobile.de no respondió a ninguna estrategia de scraping: '.$lastException->getMessage())
                : 'No se pudo cargar el anuncio tras intentar múltiples estrategias.'
        );
    }

    /**
     * Detecta si el contenido es un payload de React Server Components (RSC).
     */
    private function isRscPayload(string $body): bool
    {
        // RSC payload comienza con arrays JSON del protocolo Flight
        // o está embebido en el HTML con marcadores específicos
        if (preg_match('/^\s*\[/', $body)) {
            $decoded = json_decode($body, true);
            if (is_array($decoded) && isset($decoded[0]) && $decoded[0] === '$') {
                return true;
            }
        }

        // Buscar marcadores RSC en cualquier parte del body
        $rscPatterns = [
            '/<!--\$-->/s',
            '/\[\"\$\",\"html\"/s',
            '/\"\\\$L\d+\"/s',
            '/\\\$\\$L\d+/s',
            '/\\\n\"\\\$\",\"html\"/s',
        ];

        foreach ($rscPatterns as $pattern) {
            if (preg_match($pattern, $body)) {
                return true;
            }
        }

        return false;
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

        // Intentar extraer datos de React/Next.js (window.__INITIAL_STATE__ o __NEXT_DATA__)
        if (preg_match('/<script[^>]*id=["\']__NEXT_DATA__["\'][^>]*>(.*?)<\/script>/s', $html, $nextMatches)) {
            $nextData = json_decode($nextMatches[1], true);
            if (is_array($nextData)) {
                $extracted = $this->parseNextJsData($nextData);
                foreach ($extracted as $key => $value) {
                    if ($value !== null) {
                        $data[$key] = $value;
                    }
                }
                if ($data['price_eur'] !== null) {
                    return $data;
                }
            }
        }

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

                // Excluir JSON-LD de configuración del sitio (tienen I18N o children)
                $isSiteConfig = isset($json['I18N']) || isset($json['children']) || isset($json['messages']);

                if ($hasVehicleData && ! $isSiteConfig) {
                    return $this->parseJsonLd($json, $data);
                }
            }
        }

        return $this->parseHtmlFallback($html, $data);
    }

    private function parseNextJsData(array $data, array &$result = []): array
    {
        // Buscar en props.pageProps.ad o estructuras similares
        $props = $data['props'] ?? [];
        $pageProps = $props['pageProps'] ?? [];

        // Intentar múltiples rutas posibles
        $adData = $pageProps['ad'] ?? $pageProps['vehicle'] ?? $pageProps['listing'] ?? null;

        // Si no encontramos, buscar recursivamente en toda la estructura
        if (! $adData || ! is_array($adData)) {
            foreach ($data as $key => $value) {
                if (is_array($value)) {
                    $found = $this->parseNextJsData($value, $result);
                    if ($found['price_eur'] ?? null) {
                        return $found;
                    }
                }
            }

            return $result;
        }

        // Mapeo de campos comunes en APIs de anuncios
        if (isset($adData['price'])) {
            $result['price_eur'] = (float) $adData['price'];
        }
        if (isset($adData['priceAmount'])) {
            $result['price_eur'] = (float) $adData['priceAmount'];
        }
        if (isset($adData['make'])) {
            $result['brand'] = $adData['make'];
        }
        if (isset($adData['manufacturer'])) {
            $result['brand'] = $adData['manufacturer'];
        }
        if (isset($adData['model'])) {
            $result['model'] = $adData['model'];
        }
        if (isset($adData['modelName'])) {
            $result['model'] = $adData['modelName'];
        }
        if (isset($adData['firstRegistrationDate']) || isset($adData['firstRegistration'])) {
            $year = $adData['firstRegistrationDate'] ?? $adData['firstRegistration'];
            $result['year'] = (int) substr($year, 0, 4);
        }
        if (isset($adData['mileage'])) {
            $result['mileage_km'] = (int) $adData['mileage'];
        }
        if (isset($adData['mileageKilometers'])) {
            $result['mileage_km'] = (int) $adData['mileageKilometers'];
        }
        if (isset($adData['co2'])) {
            $result['co2_emissions'] = (int) $adData['co2'];
        }
        if (isset($adData['fuel'])) {
            $result['fuel_type'] = $this->normalizeFuel($adData['fuel']);
        }
        if (isset($adData['power'])) {
            $result['power_kw'] = (float) $adData['power'];
        }
        if (isset($adData['engineSize'])) {
            $result['engine_cc'] = (int) $adData['engineSize'];
        }
        if (isset($adData['transmission'])) {
            $result['transmission'] = $this->normalizeTransmission($adData['transmission']);
        }

        return $result;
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

        // Múltiples formatos de precio en JSON-LD
        if (isset($json['offers']['price'])) {
            $data['price_eur'] = (float) $json['offers']['price'];
        } elseif (isset($json['offers']['priceSpecification']['price'])) {
            $data['price_eur'] = (float) $json['offers']['priceSpecification']['price'];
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
        // =====================================================
        // Estrategia 1: data-testid de Key Features (más fiable)
        // =====================================================
        // Extraer precio del headlineLarge (etiqueta de precio principal)
        if (preg_match('/typography-module__luTpGq__headlineLarge[^>]*>\s*([\d.]+)\s*€/i', $html, $m)) {
            $data['price_eur'] = (float) str_replace('.', '', $m[1]);
        } elseif (preg_match('/MainPriceArea-module__ZyKtEq__mainPrice[^>]*>([\d.]+)\s*€/i', $html, $m)) {
            $data['price_eur'] = (float) str_replace('.', '', $m[1]);
        }

        // Extraer título del h2 con la clase específica de Mobile.de
        if (preg_match('/<h2[^>]*class="[^"]*MainCtaBox[^"]*title[^"]*"[^>]*>(.*?)<\/h2>/s', $html, $m)) {
            $data['title'] = trim(strip_tags($m[1]));
        }
        // Subtítulo (variante)
        if (empty($data['title']) && preg_match('/<title>(.*?)<\/title>/s', $html, $m)) {
            $data['title'] = trim(html_entity_decode($m[1]));
        }

        // Extraer key features por data-testid
        $featurePatterns = [
            'mileage' => '/data-testid="vip-key-features-list-item-mileage"[^>]*>.*?<h4[^>]*>([\d.]+)\s*km/is',
            'power' => '/data-testid="vip-key-features-list-item-power"[^>]*>.*?<h4[^>]*>([\d.]+)\s*kW\s*\(/is',
            'fuel' => '/data-testid="vip-key-features-list-item-fuel"[^>]*>.*?<h4[^>]*>(.*?)<\/h4>/is',
            'transmission' => '/data-testid="vip-key-features-list-item-transmission"[^>]*>.*?<h4[^>]*>(.*?)<\/h4>/is',
            'year' => '/data-testid="vip-key-features-list-item-firstRegistration"[^>]*>.*?<h4[^>]*>(\d{2})\/(\d{4})<\/h4>/is',
        ];

        foreach ($featurePatterns as $key => $pattern) {
            if (preg_match($pattern, $html, $m)) {
                if ($key === 'mileage') {
                    $data['mileage_km'] = (int) str_replace('.', '', $m[1]);
                } elseif ($key === 'power') {
                    $data['power_kw'] = (float) $m[1];
                } elseif ($key === 'fuel') {
                    $data['fuel_type'] = $this->normalizeFuel($m[1]);
                } elseif ($key === 'transmission') {
                    $data['transmission'] = $this->normalizeTransmission($m[1]);
                } elseif ($key === 'year') {
                    $data['year'] = (int) $m[2];
                }
            }
        }

        // =====================================================
        // Estrategia 2: Tabla de datos técnicos (dt/dd con data-testid)
        // =====================================================
        $techPatterns = [
            'mileage' => '/data-testid="mileage-item"[^>]*>.*?<\/dt>\s*<dd[^>]*>([\d.]+)\s*km/is',
            'power' => '/data-testid="power-item"[^>]*>.*?<\/dt>\s*<dd[^>]*>([\d.]+)\s*kW\s*\(/is',
            'engine' => '/data-testid="cubicCapacity-item"[^>]*>.*?<\/dt>\s*<dd[^>]*>([\d.]+)\s*ccm/is',
            'fuel' => '/data-testid="fuel-item"[^>]*>.*?<\/dt>\s*<dd[^>]*>\s*(.*?)\s*</is',
            'co2' => '/data-testid="envkv\.co2Emissions-item"[^>]*>.*?<\/dt>\s*<dd[^>]*>([\d.]+)\s*g\/km/is',
            'transmission' => '/data-testid="transmission-item"[^>]*>.*?<\/dt>\s*<dd[^>]*>(.*?)<\/dd>/is',
            'year' => '/data-testid="firstRegistration-item"[^>]*>.*?<\/dt>\s*<dd[^>]*>(\d{2})\/(\d{4})/is',
            'doors' => '/data-testid="doorCount-item"[^>]*>.*?<\/dt>\s*<dd[^>]*>([\d\/]+)/is',
        ];

        foreach ($techPatterns as $key => $pattern) {
            if (preg_match($pattern, $html, $m)) {
                if ($key === 'mileage' && $data['mileage_km'] === null) {
                    $data['mileage_km'] = (int) str_replace('.', '', $m[1]);
                } elseif ($key === 'power' && $data['power_kw'] === null) {
                    $data['power_kw'] = (float) $m[1];
                } elseif ($key === 'engine') {
                    $data['engine_cc'] = (int) str_replace('.', '', $m[1]);
                } elseif ($key === 'fuel' && $data['fuel_type'] === 'other') {
                    $data['fuel_type'] = $this->normalizeFuel(trim($m[1]));
                } elseif ($key === 'co2') {
                    $data['co2_emissions'] = (int) $m[1];
                } elseif ($key === 'transmission' && $data['transmission'] === 'unknown') {
                    $data['transmission'] = $this->normalizeTransmission(trim($m[1]));
                } elseif ($key === 'year' && $data['year'] === null) {
                    $data['year'] = (int) $m[2];
                }
            }
        }

        // =====================================================
        // Estrategia 3: Marcas y modelos desde el título visible
        // =====================================================
        // Extraer marca del título: "Volkswagen Golf" → brand=Volkswagen
        $makesList = 'Volkswagen|BMW|Mercedes|Audi|Porsche|Ford|Opel|Renault|Peugeot|Citroen|Fiat|Seat|Skoda|Toyota|Honda|Nissan|Mazda|Hyundai|Kia|Mitsubishi|Subaru|Suzuki|Dacia|Mini|Smart|Jaguar|Land\s*Rover|Volvo|Alfa\s*Romeo|Ferrari|Lamborghini|Maserati|Bentley|Rolls\-Royce|Aston\s*Martin|Lexus|Infiniti|Jeep|Dodge|Chevrolet|Cadillac|Chrysler|Tesla|Polestar|Cupra|DS';
        if (empty($data['brand']) && preg_match('/<h2[^>]*class="[^"]*MainCtaBox[^"]*title[^"]*"[^>]*>('.$makesList.')/i', $html, $m)) {
            $data['brand'] = trim($m[1]);
            // Extraer modelo: después de la marca, primera palabra
            if (preg_match('/<h2[^>]*class="[^"]*MainCtaBox[^"]*title[^"]*"[^>]*>'.$makesList.'\s+([^\s<,]+)/i', $html, $m2)) {
                $data['model'] = trim($m2[1]);
            }
        }

        // =====================================================
        // Estrategia 4: Ubicación del vendedor
        // =====================================================
        if (preg_match('/MainSellerInfo-module__[^"]*address[^>]*>\s*DE-(\d+\s*[^<]+)/i', $html, $m)) {
            $data['location'] = 'DE, '.trim($m[1]);
        }

        // =====================================================
        // Estrategia 5: Imágenes
        // =====================================================
        if (preg_match_all('/srcset="[^"]*https:\/\/img\.classistatic\.de\/api\/v1\/mo-prod\/images\/([a-f0-9-]+)\?rule=mo-1600/i', $html, $imgMatches)) {
            $data['images'] = array_unique(array_map(
                fn ($id) => "https://img.classistatic.de/api/v1/mo-prod/images/{$id}?rule=mo-1600",
                $imgMatches[1]
            ));
        }

        return $this->fillModelFromTitle($data);
    }

    private function parseHtmlFallbackLegacy(string $html, array $data): array
    {
        $patterns = [
            'title' => '/<h1[^>]*class="[^"]*vehicle-header[^"]*"[^>]*>(.*?)<\/h1>/s',
            'price' => '/<span[^>]*class="[^"]*price-block[^"]*"[^>]*>([\d.,]+)\s*€/i',
            'price_alt' => '/(?:data-testid="price"|class="[^"]*price[^"]*"[^>]*>)\s*([\d.,]+)\s*€/i',
            'price_eur_alt' => '/price["\']?\s*:\s*["\']?([\d.,]+)["\']?/i',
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

                if ($key === 'price' || $key === 'price_alt') {
                    $data['price_eur'] = (float) str_replace(['.', ','], ['', '.'], $val);
                } elseif ($key === 'price_eur_alt') {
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
