<?php

namespace App\Modules\VehicleImport\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Servicio para scrapear mobile.de via Apify + actor 3x1t/mobile-de-scraper-ppr.
 *
 * El actor (Pay Per Result) recibe una URL de detalle de mobile.de
 * y devuelve hasta 20 items con brand, model, price, attributes, images, etc.
 *
 * Estrategia síncrona: POST /run-sync con timeout para esperar el resultado
 * directamente. Si tarda más, hace polling ligero.
 */
class ApifyMobileDeService
{
    private const BASE_URL = 'https://api.apify.com/v2';

    public function scrape(string $url): array
    {
        $token = config('scrape.apify.token');
        if (! $token) {
            throw new InvalidArgumentException('APIFY_API_TOKEN no configurado.');
        }

        $actorId = config('scrape.apify.actor_id', '3x1t~mobile-de-scraper-ppr');
        $timeout = (int) config('scrape.apify.timeout', 90);

        $id = $this->extractId($url);
        if (! $id) {
            throw new InvalidArgumentException('URL de mobile.de inválida (sin ID).');
        }

        $detailUrl = "https://suchen.mobile.de/fahrzeuge/details.html?id={$id}";

        Log::info('[ApifyMobileDeService] Starting', ['url' => $detailUrl]);

        $start = microtime(true);

        // Paso 1: lanzar run (asíncrono, devolvemos inmediatamente)
        $response = Http::timeout(30)
            ->post(self::BASE_URL."/acts/{$actorId}/runs?token={$token}", [
                'detailsPageUrls' => [$detailUrl],
                'searchUrls' => [],
            ]);

        if ($response->failed()) {
            Log::warning('[ApifyMobileDeService] Failed to start run', [
                'status' => $response->status(),
                'body' => substr($response->body(), 0, 200),
            ]);
            throw new InvalidArgumentException('No se pudo iniciar el actor de Apify.');
        }

        $runId = $response->json('data.id');
        if (! $runId) {
            throw new InvalidArgumentException('Apify no devolvió run ID.');
        }

        // Paso 2: esperar finalización con polling corto
        $deadline = microtime(true) + $timeout;
        $status = 'RUNNING';
        while (microtime(true) < $deadline) {
            sleep(3);
            $runResponse = Http::timeout(10)
                ->get(self::BASE_URL."/actor-runs/{$runId}?token={$token}");
            if ($runResponse->failed()) {
                continue;
            }
            $status = $runResponse->json('data.status') ?? 'UNKNOWN';
            if (in_array($status, ['SUCCEEDED', 'FAILED', 'ABORTED', 'TIMED-OUT'], true)) {
                break;
            }
        }

        if ($status !== 'SUCCEEDED') {
            Log::warning('[ApifyMobileDeService] Run did not succeed', [
                'run_id' => $runId,
                'status' => $status,
                'elapsed' => round(microtime(true) - $start, 2),
            ]);
            throw new InvalidArgumentException("Apify run no completado (status: {$status}).");
        }

        // Paso 3: obtener resultados del dataset
        $datasetId = $response->json('data.defaultDatasetId');
        $itemsResponse = Http::timeout(15)
            ->get(self::BASE_URL."/datasets/{$datasetId}/items?token={$token}");

        if ($itemsResponse->failed()) {
            throw new InvalidArgumentException('No se pudieron leer los resultados de Apify.');
        }

        $items = $itemsResponse->json();
        if (! is_array($items) || empty($items)) {
            throw new InvalidArgumentException('Apify no devolvió resultados.');
        }

        // Buscar el item con el ID solicitado
        $item = collect($items)->firstWhere('id', $id) ?? $items[0];

        $elapsed = round(microtime(true) - $start, 2);
        Log::info('[ApifyMobileDeService] Success', [
            'run_id' => $runId,
            'item_id' => $item['id'] ?? null,
            'elapsed_s' => $elapsed,
            'results_count' => count($items),
        ]);

        return $this->mapToStandardFormat($item, $url);
    }

    /**
     * Mapea la salida de Apify al formato estándar del scraper.
     */
    private function mapToStandardFormat(array $item, string $sourceUrl): array
    {
        $attrs = $item['attributes'] ?? [];

        // Precio (puede venir como array con total.amount o como número)
        $priceEur = null;
        if (isset($item['price']['total']['amount'])) {
            $priceEur = (float) $item['price']['total']['amount'];
        } elseif (isset($item['price']['amount'])) {
            $priceEur = (float) $item['price']['amount'];
        } elseif (is_numeric($item['price'] ?? null)) {
            $priceEur = (float) $item['price'];
        }

        // Potencia (Power: "169 kW (230 hp)")
        $powerKw = null;
        if (preg_match('/([\d.,]+)\s*kW/u', $attrs['Power'] ?? '', $m)) {
            $powerKw = (float) str_replace(',', '.', $m[1]);
        }

        // Kilometraje (Mileage: "100,000 km")
        $mileageKm = null;
        if (preg_match('/([\d.,]+)\s*km/u', $attrs['Mileage'] ?? '', $m)) {
            $mileageKm = (int) str_replace(['.', ','], '', $m[1]);
        }

        // Año (First Registration: "04/2019")
        $year = null;
        if (preg_match('/(\d{2})\/(\d{4})/u', $attrs['First Registration'] ?? '', $m)) {
            $year = (int) $m[2];
        }

        // Combustible
        $fuelMap = [
            'Petrol' => 'gasoline', 'Diesel' => 'diesel',
            'Electric' => 'electric', 'Hybrid' => 'hybrid',
            'LPG' => 'lpg', 'CNG' => 'cng', 'Hydrogen' => 'hydrogen',
        ];
        $fuelType = null;
        foreach ($fuelMap as $label => $val) {
            if (str_contains($attrs['Fuel'] ?? '', $label)) {
                $fuelType = $val;
                break;
            }
        }

        // Transmisión
        $transmission = null;
        $transAttr = strtolower($attrs['Transmission'] ?? '');
        if (str_contains($transAttr, 'automatic')) {
            $transmission = 'automatic';
        } elseif (str_contains($transAttr, 'manual') || str_contains($transAttr, 'schalt')) {
            $transmission = 'manual';
        }

        // CO2 (Emission Class / CO2 emission)
        $co2 = null;
        if (preg_match('/(\d+)\s*g\/km/u', $attrs['CO2 emission'] ?? '', $m)) {
            $co2 = (int) $m[1];
        }

        // Imágenes
        $images = [];
        if (! empty($item['images']) && is_array($item['images'])) {
            $images = array_map(fn ($i) => is_array($i) ? ($i['url'] ?? null) : $i, $item['images']);
            $images = array_values(array_filter($images));
        } elseif (! empty($item['previewImage'])) {
            $images = [$item['previewImage']];
        }

        // Localización (de dealerDetails)
        $location = null;
        if (! empty($item['dealerDetails']['address'])) {
            $addr = $item['dealerDetails']['address'];
            $parts = array_filter([$addr['city'] ?? null, $addr['country'] ?? null]);
            $location = implode(', ', $parts);
        }

        return [
            'brand' => $item['brand'] ?? null,
            'model' => $item['model'] ?? null,
            'title' => $item['title'] ?? null,
            'price_eur' => $priceEur,
            'year' => $year,
            'mileage_km' => $mileageKm,
            'co2_emissions' => $co2,
            'fuel_type' => $fuelType,
            'power_kw' => $powerKw,
            'engine_cc' => $this->parseEngineCc($attrs['Cubic Capacity'] ?? ''),
            'transmission' => $transmission,
            'seller_type' => isset($item['dealerDetails']) ? 'dealer' : 'private',
            'location' => $location,
            'images' => $images,
            'source_url' => $sourceUrl,
            'scraped_at' => now()->toISOString(),
            'scrape_strategy' => 'Apify-3x1t',
        ];
    }

    private function parseEngineCc(string $value): ?int
    {
        if (preg_match('/([\d.,]+)\s*ccm/u', $value, $m)) {
            return (int) str_replace(['.', ','], '', $m[1]);
        }

        return null;
    }

    private function extractId(string $url): ?string
    {
        if (preg_match('/[?&]id=(\d+)/', $url, $m)) {
            return $m[1];
        }

        return null;
    }
}
