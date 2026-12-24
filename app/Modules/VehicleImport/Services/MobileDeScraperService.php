<?php

namespace App\Modules\VehicleImport\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class MobileDeScraperService
{
    private const BASE_URL = 'https://www.mobile.de';

    private const AUTOSCOUT24_BASE = 'https://www.autoscout24.es';

    private const SCRAPER_API_URL = 'https://api.scraperapi.com/';

    private const SCRAPER_API_KEY = 'f23989d39ebf51d62b262e896704c0f3';

    private const SCRAPINGBEE_API_URL = 'https://app.scrapingbee.com/api/v1/';

    private const SCRAPINGBEE_API_KEY = 'FLR4T505UM7PUZ79BPYBJWFN2Z5GPP9ZM8ECV1PNB5ND7DYWYVKYU5XNFDP9T4QZYL5W92WMRXZ0N424';

    private const FIRECRAWL_API_URL = 'https://api.firecrawl.dev/v1/scrape';

    private const FIRECRAWL_API_KEY = 'fc-90ed3e6d087e4aba9159e24979b3dbe7';

    public function __construct(
        private readonly ScrapeCircuitBreaker $circuitBreaker,
        private readonly ScrapeGuard $guard,
    ) {}

    public function scrape(string $url): array
    {
        Log::info('[MobileDeScraperService] scrape() called', ['url' => $url]);
        $normalizedUrl = $this->normalizeUrl($url);
        $cacheKey = 'mobile_de_scrape_'.md5($normalizedUrl);
        $failureCacheKey = 'mobile_de_failure_'.md5($normalizedUrl);
        $successTtl = (int) config('scrape.cache.success_ttl', 86400);
        $failureTtl = (int) config('scrape.cache.failure_ttl', 1800);

        // 1) Cache de éxito
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            Log::info('[MobileDeScraperService] Cache hit (success)', ['url' => $normalizedUrl]);

            return $cached;
        }

        // 2) Cache de fallo reciente — no reintentar antes de failure_ttl
        if (Cache::has($failureCacheKey)) {
            $remaining = Cache::get($failureCacheKey);
            Log::warning('[MobileDeScraperService] Cache hit (recent failure)', [
                'url' => $normalizedUrl,
                'retry_after' => $remaining,
            ]);
            throw new InvalidArgumentException(
                "Mobile.de fue scrapeado hace poco sin éxito. Reintenta en {$remaining}s."
            );
        }

        return Cache::remember($cacheKey, $successTtl, function () use ($normalizedUrl, $failureCacheKey, $failureTtl) {
            try {
                return $this->doScrape($normalizedUrl);
            } catch (\Throwable $e) {
                // Cachear el fallo brevemente para no martillear el endpoint
                Cache::put($failureCacheKey, $failureTtl, $failureTtl);
                Cache::forget('mobile_de_scrape_'.md5($normalizedUrl));
                throw $e;
            }
        });
    }

    private function normalizeUrl(string $url): string
    {
        if (str_contains($url, 'autoscout24')) {
            return $url;
        }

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
        if (str_contains($url, 'autoscout24')) {
            return $this->scrapeAutoScout24($url);
        }

        return $this->scrapeMobileDe($url);
    }

    private function scrapeMobileDe(string $url): array
    {
        Log::info('[MobileDeScraperService] scrapeMobileDe() started', ['url' => $url]);

        $id = $this->extractId($url);
        $cleanUrl = $id ? "https://m.mobile.de/fahrzeuge/details.html?id={$id}" : $url;
        $targetDomain = 'm.mobile.de';

        // Circuit breaker: si mobile.de está baneado, no insistir
        if (! $this->circuitBreaker->allow($targetDomain)) {
            $retryAfter = $this->circuitBreaker->retryAfter($targetDomain);
            Log::warning('[MobileDeScraperService] Circuit breaker OPEN for mobile.de', [
                'retry_after_seconds' => $retryAfter,
            ]);
            throw new InvalidArgumentException(
                'Mobile.de está temporalmente bloqueado. Reintenta en ~'.ceil($retryAfter / 60).' minutos.'
            );
        }

        // Rate limit + cooldown
        if ($this->guard->inCooldown($targetDomain)) {
            throw new InvalidArgumentException(
                "Rate limit activo. Reintenta en {$this->guard->coolDownOnLimit}s."
            );
        }

        // Estrategias que devuelven HTML (necesitan parseo posterior)
        $htmlStrategies = [
            ['callback' => 'fetchFromFirecrawl', 'args' => [$cleanUrl], 'label' => 'Firecrawl'],
            ['callback' => 'fetchFromScrapingBee', 'args' => [$cleanUrl, ['stealth_proxy' => 'true'], 45], 'label' => 'ScrapingBee-stealth'],
            ['callback' => 'fetchFromScrapingBee', 'args' => [$cleanUrl, ['premium_proxy' => 'true', 'render_js' => 'false'], 30], 'label' => 'ScrapingBee-premium'],
            ['callback' => 'fetchFromScraperAPI', 'args' => [$cleanUrl, 'false', 20], 'label' => 'ScraperAPI'],
        ];

        if ($id) {
            $htmlStrategies[] = ['callback' => 'fetchFromMobileAPI', 'args' => [$id], 'label' => 'MobileAPI'];
        }

        // Estrategia Apify: devuelve datos ya parseados (no HTML)
        // Se intenta primero si hay token configurado y es un ID válido
        if ($id && config('scrape.apify.token')) {
            try {
                $this->guard->waitJitter();
                if ($this->guard->canRequest($targetDomain)) {
                    $this->guard->recordRequest($targetDomain);
                    Log::info('[MobileDeScraperService] Trying Apify strategy first');
                    $apifyData = app(ApifyMobileDeService::class)->scrape($cleanUrl);
                    if ($apifyData['price_eur'] && $apifyData['brand']) {
                        $this->circuitBreaker->recordSuccess($targetDomain);

                        return $this->finalizeData($apifyData, $cleanUrl, 'Apify');
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('[MobileDeScraperService] Apify strategy failed', [
                    'error' => $e->getMessage(),
                ]);
                $this->circuitBreaker->recordFailure($targetDomain);
            }
        }

        foreach ($htmlStrategies as $strategy) {
            // Antes de cada request: jitter + rate limit
            $this->guard->waitJitter();

            if (! $this->guard->canRequest($targetDomain)) {
                $this->guard->triggerCooldown($targetDomain);
                Log::warning('[MobileDeScraperService] Rate limit hit, cooling down', [
                    'domain' => $targetDomain,
                ]);
                break;
            }

            $this->guard->recordRequest($targetDomain);

            try {
                $html = $this->{$strategy['callback']}(...$strategy['args']);

                if ($html) {
                    $data = $this->parseHtml($html, $cleanUrl);
                    if ($data['price_eur'] && $data['brand']) {
                        $this->circuitBreaker->recordSuccess($targetDomain);

                        return $this->finalizeData($data, $cleanUrl, $strategy['label']);
                    }
                }

                // Fetch devolvió HTML pero sin precio/marca — contar como fallo suave
                $this->circuitBreaker->recordFailure($targetDomain);
            } catch (\Throwable $e) {
                Log::warning('[MobileDeScraperService] Strategy failed', [
                    'strategy' => $strategy['label'],
                    'error' => $e->getMessage(),
                ]);
                $this->circuitBreaker->recordFailure($targetDomain);
            }
        }

        throw new InvalidArgumentException(
            'No se pudo obtener datos del anuncio. Prueba con otro enlace o inténtalo más tarde.'
        );
    }

    private function extractId(string $url): ?string
    {
        if (preg_match('/[?&]id=(\d+)/', $url, $m)) {
            return $m[1];
        }

        return null;
    }

    private function fetchFromScrapingBee(string $url, array $extraParams, int $timeout): ?string
    {
        $params = array_merge([
            'api_key' => self::SCRAPINGBEE_API_KEY,
            'url' => $url,
            'country_code' => 'de',
        ], $extraParams);

        $apiUrl = self::SCRAPINGBEE_API_URL.'?'.http_build_query($params);

        $ch = curl_init($apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
        ]);
        $html = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($code !== 200 || strlen($html) < 2000) {
            Log::warning('[MobileDeScraperService] ScrapingBee failed', [
                'code' => $code,
                'params' => array_keys($extraParams),
            ]);

            return null;
        }

        $this->saveDebugHtml($html, 'ScrapingBee-'.implode('+', array_keys($extraParams)), $url);

        return $html;
    }

    private function fetchFromFirecrawl(string $url): ?string
    {
        // Solicitar también markdown para extraer título/precio (Firecrawl no devuelve <title>)
        $ch = curl_init(self::FIRECRAWL_API_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer '.self::FIRECRAWL_API_KEY,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode([
                'url' => $url,
                'formats' => ['html', 'markdown'],
                'waitFor' => 5000,
                'actions' => [
                    ['type' => 'wait', 'milliseconds' => 5000],
                ],
            ]),
        ]);
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($code !== 200 || $resp === false) {
            Log::warning('[MobileDeScraperService] Firecrawl failed', ['code' => $code]);

            return null;
        }

        $data = json_decode($resp, true);
        $html = $data['data']['html'] ?? null;

        if (! $html || strlen($html) < 5000) {
            Log::warning('[MobileDeScraperService] Firecrawl no HTML', ['resp' => substr($resp, 0, 200)]);

            return null;
        }

        // Firecrawl no devuelve <title> ni <meta>, los inyectamos desde el markdown
        $markdown = $data['data']['markdown'] ?? '';
        if ($markdown) {
            $html = $this->firecrawlInjectMetadata($html, $markdown);
        }

        $this->saveDebugHtml($html, 'Firecrawl', $url);

        return $html;
    }

    private function firecrawlInjectMetadata(string $html, string $markdown): string
    {
        // Extraer título desde alt de la primera imagen (Ford Focus) + precio (14.690 €)
        $title = null;
        $price = null;
        $descriptionParts = [];

        if (preg_match('/!\[\s*([A-ZÄÖÜ][a-zA-Zäöüß\s-]+?)\s*\]\(/u', $markdown, $m)) {
            $title = trim($m[1]);
        }

        // Buscar precio (primer match con formato alemán: 14.690 € o 11.450 €)
        if (preg_match('/([\d]{1,3}\.\d{3})\s*€/u', $markdown, $m)) {
            $price = (float) str_replace('.', '', $m[1]);
        }

        // Descripción técnica: líneas cortas con datos
        foreach (preg_split('/\R/', $markdown) as $line) {
            $line = trim(strip_tags($line));
            if ($line && strlen($line) < 80 && preg_match('/(km|kW|PS|Benzin|Diesel|Automatik|Schaltung|Elektro)/iu', $line)) {
                $descriptionParts[] = $line;
                if (count($descriptionParts) >= 8) {
                    break;
                }
            }
        }

        if (! $title && ! $price) {
            return $html;
        }

        $titleHtml = $title ? "<title>{$title} für ".number_format($price, 0, ',', '.').' €</title>' : '';
        $descHtml = ! empty($descriptionParts) ? '<meta name="description" content="'.htmlspecialchars(implode(' • ', $descriptionParts)).'">' : '';

        return "<html><head>{$titleHtml}{$descHtml}</head><body>{$html}</body></html>";
    }

    private function fetchFromScraperAPI(string $url, string $render, int $timeout): ?string
    {
        $apiUrl = 'https://api.scraperapi.com/?api_key='.self::SCRAPER_API_KEY
            .'&render='.$render
            .'&url='.$url;

        $ctx = stream_context_create(['http' => ['timeout' => $timeout]]);
        set_error_handler(fn () => null);
        $html = @file_get_contents($apiUrl, false, $ctx);
        restore_error_handler();

        if ($html === false || strlen($html) < 1000) {
            Log::warning('[MobileDeScraperService] ScraperAPI failed', ['render' => $render]);

            return null;
        }

        $this->saveDebugHtml($html, "ScraperAPI-render=$render", $url);

        return $html;
    }

    private function fetchFromMobileAPI(string $id): ?string
    {
        $url = "https://m.mobile.de/api/v1/vehicles/{$id}";
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => $this->curlHeadersFromGuard(),
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_ENCODING => '', // aceptar gzip
        ]);
        $html = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($code !== 200 || strlen($html) < 1000) {
            Log::warning('[MobileDeScraperService] MobileAPI failed', ['code' => $code]);

            return null;
        }

        // Extraer marca/modelo/precio/km del JSON __INITIAL_STATE__ y sintetizar <title>/<meta>
        $metadata = $this->extractFromInitialState($html);

        if ($metadata) {
            $title = "{$metadata['make']} {$metadata['model']} für ".number_format($metadata['price'], 0, ',', '.').' €';
            $desc = ($metadata['mileage'] ?? '').' km · '.($metadata['power_kw'] ?? '').' kW';
            $html = "<html><head><title>{$title}</title>"
                .'<meta name="description" content="'.htmlspecialchars(trim($desc, '· ')).'">'
                ."</head><body>{$html}</body></html>";
        }

        $this->saveDebugHtml($html, 'MobileAPI', $url);

        return $html;
    }

    private function extractFromInitialState(string $html): ?array
    {
        if (! preg_match('/__INITIAL_STATE__\s*=\s*\{/', $html, $start, PREG_OFFSET_CAPTURE)) {
            return null;
        }
        $offset = $start[0][1] + strlen($start[0][0]);
        $depth = 0;
        $len = strlen($html);
        $end = $offset;
        for ($i = $offset; $i < $len; $i++) {
            if ($html[$i] === '{') {
                $depth++;
            } elseif ($html[$i] === '}') {
                $depth--;
                if ($depth === 0) {
                    $end = $i + 1;
                    break;
                }
            }
        }
        $json = substr($html, $offset, $end - $offset);
        $data = json_decode($json, true);
        if (! is_array($data)) {
            return null;
        }

        $price = $data['search']['vip']['current']['price']['grs']['amount'] ?? null;
        $make = $data['search']['vip']['current']['make']['localized'] ?? null;
        $model = $data['search']['vip']['current']['model']['localized'] ?? null;

        if (! $make || ! $model || ! $price) {
            return null;
        }

        $mileage = $data['search']['vip']['current']['mileage'] ?? null;
        $power = $data['search']['vip']['current']['power'] ?? null;

        return [
            'make' => $make,
            'model' => $model,
            'price' => (float) $price,
            'mileage' => $mileage,
            'power_kw' => $power,
        ];
    }

    private function saveDebugHtml(string $html, string $strategy, string $url): void
    {
        try {
            $path = storage_path('logs/scraper_debug.html');
            $content = "<!-- Strategy: $strategy | URL: $url | Date: ".now()." -->\n".$html;
            File::put($path, $content);
        } catch (\Exception $e) {
            Log::error('[MobileDeScraperService] Failed to save debug HTML: '.$e->getMessage());
        }
    }

    private function finalizeData(array $data, string $url, string $strategy): array
    {
        $data['source_url'] = $url;
        $data['scraped_at'] = now()->toISOString();
        $data['scrape_strategy'] = $strategy;
        Log::info('[MobileDeScraperService] Success', ['strategy' => $strategy, 'price' => $data['price_eur']]);

        return $data;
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

        // Intentar extraer datos de React/Next.js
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

        // Intentar múltiples scripts JSON-LD
        if (preg_match_all('/<script[^>]*type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/s', $html, $matches)) {
            foreach ($matches[1] as $jsonString) {
                $json = json_decode($jsonString, true);
                if (! is_array($json)) {
                    continue;
                }

                $type = $json['@type'] ?? '';
                $hasVehicleData = isset($json['brand']) || isset($json['offers']) || isset($json['vehicleModelDate']) ||
                    str_contains(strtolower((string) $type), 'car') || str_contains(strtolower((string) $type), 'vehicle');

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
        $props = $data['props'] ?? [];
        $pageProps = $props['pageProps'] ?? [];

        $adData = $pageProps['ad'] ?? $pageProps['vehicle'] ?? $pageProps['listing'] ?? null;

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
        // Estrategia 0: Título y meta descripción (más estable)
        // =====================================================
        // Extraer título completo: "Ford Focus für 14.690 €"
        if (preg_match('/<title[^>]*>([^<]+?)für[^<]*?([\d.,]+)\s*(?:&nbsp;)?\s*€/iu', $html, $m)) {
            $titleText = html_entity_decode($m[1]);
            $data['title'] = trim($titleText).' für '.$m[2].' €';

            // Precio desde el título
            $data['price_eur'] = (float) str_replace(['.', ','], '', $m[2]);

            $makesList = 'Volkswagen|BMW|Mercedes|Audi|Porsche|Ford|Opel|Renault|Peugeot|Citroen|Fiat|Seat|Skoda|Toyota|Honda|Nissan|Mazda|Hyundai|Kia|Mitsubishi|Subaru|Suzuki|Dacia|Mini|Smart|Jaguar|Land\s*Rover|Volvo|Alfa\s*Romeo|Ferrari|Lamborghini|Maserati|Bentley|Rolls\-Royce|Aston\s*Martin|Lexus|Infiniti|Jeep|Dodge|Chevrolet|Cadillac|Chrysler|Tesla|Polestar|Cupra|DS';
            if (preg_match('/('.$makesList.')\s+([^\s<]+)/iu', $titleText, $m2)) {
                $data['brand'] = trim($m2[1]);
                $data['model'] = trim($m2[2]);
            }
        }

        // Extraer de meta descripción
        $desc = null;
        if (preg_match('/<meta[^>]*name="description"[^>]*content="([^"]+)"/iu', $html, $m)) {
            $desc = html_entity_decode($m[1]);
        } elseif (preg_match('/<meta[^>]*content="([^"]+)"[^>]*name="description"/iu', $html, $m)) {
            $desc = html_entity_decode($m[1]);
        } elseif (preg_match('/<meta[^>]*property="og:description"[^>]*content="([^"]+)"/iu', $html, $m)) {
            $desc = html_entity_decode($m[1]);
        } elseif (preg_match('/<meta[^>]*data-rh="true"[^>]*content="([^"]+)"/iu', $html, $m)) {
            $desc = html_entity_decode($m[1]);
        }

        if ($desc) {
            // Kilometraje
            if (preg_match('/([\d.,]+)\s*km/u', $desc, $m2)) {
                $data['mileage_km'] = (int) str_replace(['.', ','], '', $m2[1]);
            }

            // Potencia
            if (preg_match('/([\d.,]+)\s*kW/u', $desc, $m2)) {
                $data['power_kw'] = (float) str_replace(',', '.', $m2[1]);
            }

            // Combustible
            if (preg_match('/(Benzin|Diesel|Elektro|Hybrid|Wasserstoff)/iu', $desc, $m2)) {
                $data['fuel_type'] = $this->normalizeFuel($m2[1]);
            }

            // Transmisión
            if (preg_match('/(Automatik|Schaltung|Manuell)/iu', $desc, $m2)) {
                $data['transmission'] = $this->normalizeTransmission($m2[1]);
            }

            // Año
            if (preg_match('/(\d{2})\/(\d{4})/u', $desc, $m2)) {
                $data['year'] = (int) $m2[2];
            }
        }

        // =====================================================
        // Estrategia 1: data-testid de Key Features
        // =====================================================
        if (preg_match('/typography-module__luTpGq__headlineLarge[^>]*>\s*([\d.]+)\s*€/i', $html, $m)) {
            $data['price_eur'] = (float) str_replace('.', '', $m[1]);
        } elseif (preg_match('/MainPriceArea-module__ZyKtEq__mainPrice[^>]*>([\d.]+)\s*€/i', $html, $m)) {
            $data['price_eur'] = (float) str_replace('.', '', $m[1]);
        }

        // Extraer título del h2
        if (preg_match('/<h2[^>]*class="[^"]*MainCtaBox[^"]*title[^"]*"[^>]*>(.*?)<\/h2>/s', $html, $m)) {
            $data['title'] = trim(strip_tags($m[1]));
        }
        if (empty($data['title']) && preg_match('/<title>(.*?)<\/title>/s', $html, $m)) {
            $data['title'] = trim(html_entity_decode($m[1]));
        }

        // =====================================================
        // Estrategia 2: Tabla de datos técnicos
        // =====================================================
        $techPatterns = [
            'mileage' => '/data-testid="mileage-item"[^>]*>.*?<\/dt>\s*<dd[^>]*>([\d.]+)\s*km/is',
            'power' => '/data-testid="power-item"[^>]*>.*?<\/dt>\s*<dd[^>]*>([\d.]+)\s*kW\s*\(/is',
            'engine' => '/data-testid="cubicCapacity-item"[^>]*>.*?<\/dt>\s*<dd[^>]*>([\d.]+)\s*ccm/is',
            'fuel' => '/data-testid="fuel-item"[^>]*>.*?<\/dt>\s*<dd[^>]*>\s*(.*?)\s*<\/dd>/is',
            'co2' => '/data-testid="envkv\.co2Emissions-item"[^>]*>.*?<\/dt>\s*<dd[^>]*>([\d.]+)\s*g\/km/is',
            'transmission' => '/data-testid="transmission-item"[^>]*>.*?<\/dt>\s*<dd[^>]*>(.*?)<\/dd>/is',
            'year' => '/data-testid="firstRegistration-item"[^>]*>.*?<\/dt>\s*<dd[^>]*>(\d{2})\/(\d{4})/is',
        ];

        foreach ($techPatterns as $key => $pattern) {
            if (preg_match($pattern, $html, $m)) {
                if ($key === 'mileage' && $data['mileage_km'] === null) {
                    $data['mileage_km'] = (int) str_replace('.', '', $m[1]);
                } elseif ($key === 'power' && $data['power_kw'] === null) {
                    $data['power_kw'] = (float) $m[1];
                } elseif ($key === 'engine') {
                    $data['engine_cc'] = (int) str_replace('.', '', $m[1]);
                } elseif ($key === 'fuel' && $data['fuel_type'] === null) {
                    $data['fuel_type'] = $this->normalizeFuel(trim($m[1]));
                } elseif ($key === 'co2') {
                    $data['co2_emissions'] = (int) $m[1];
                } elseif ($key === 'transmission' && $data['transmission'] === null) {
                    $data['transmission'] = $this->normalizeTransmission(trim($m[1]));
                } elseif ($key === 'year' && $data['year'] === null) {
                    $data['year'] = (int) $m[2];
                }
            }
        }

        // =====================================================
        // Estrategia 3: Imágenes
        // =====================================================
        if (preg_match_all('/srcset="[^"]*https:\/\/img\.classistatic\.de\/api\/v1\/mo-prod\/images\/([a-f0-9-]+)\?rule=mo-1600/i', $html, $imgMatches)) {
            $data['images'] = array_unique(array_map(
                fn ($id) => "https://img.classistatic.de/api/v1/mo-prod/images/{$id}?rule=mo-1600",
                $imgMatches[1]
            ));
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

    private function normalizeFuel(string $fuel): string
    {
        $fuel = strtolower(trim($fuel));
        $map = [
            'benzin' => 'gasoline',
            'diesel' => 'diesel',
            'elektro' => 'electric',
            'hybrid' => 'hybrid',
            'wasserstoff' => 'hydrogen',
        ];

        return $map[$fuel] ?? 'other';
    }

    private function normalizeTransmission(string $transmission): string
    {
        $transmission = strtolower(trim($transmission));
        $map = [
            'automatik' => 'automatic',
            'schaltung' => 'manual',
            'manuell' => 'manual',
        ];

        return $map[$transmission] ?? 'unknown';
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

        if (preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches)) {
            $json = json_decode($matches[1], true);
            if (isset($json['@type'])) {
                return $this->parseAutoScout24JsonLd($json, $data);
            }
        }

        return $data;
    }

    private function parseAutoScout24JsonLd(array $json, array $data): array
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
        }
        if (isset($json['vehicleModelDate'])) {
            $data['year'] = (int) substr($json['vehicleModelDate'], 0, 4);
        }

        return $data;
    }

    /**
     * Convierte los headers humanos del Guard al formato de curl.
     */
    private function curlHeadersFromGuard(?string $referer = null): array
    {
        $headers = $this->guard->humanHeaders($referer);
        $out = [];
        foreach ($headers as $k => $v) {
            $out[] = $k.': '.$v;
        }

        return $out;
    }
}
