<?php

namespace App\Modules\VehicleImport\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\VehicleImport\Http\Requests\StoreImportCalculationRequest;
use App\Modules\VehicleImport\Jobs\ScrapeVehicleJob;
use App\Modules\VehicleImport\Models\ImportCalculation;
use App\Modules\VehicleImport\Services\GestoriaDirectoryService;
use App\Modules\VehicleImport\Services\IedmtCalculatorService;
use App\Modules\VehicleImport\Services\MarketAggregatorService;
use App\Modules\VehicleImport\Services\MobileDeScraperService;
use App\Modules\VehicleImport\Services\OpportunityScoreService;
use App\Modules\VehicleImport\Services\SpanishMarketComparisonService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class ImportCalculationController extends Controller
{
    public function __construct(
        private readonly IedmtCalculatorService $calculator,
        private readonly MobileDeScraperService $scraper,
        private readonly SpanishMarketComparisonService $comparison,
        private readonly MarketAggregatorService $market,
        private readonly GestoriaDirectoryService $gestoria,
        private readonly OpportunityScoreService $score,
    ) {}

    public function index(Request $request): Response
    {
        $calculations = ImportCalculation::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn (ImportCalculation $calc) => $this->transform($calc));

        return Inertia::render('Import/Calculator', [
            'calculations' => $calculations,
            'provinces' => $this->calculator->provinces(),
            'co2Bands' => $this->calculator->co2Bands(),
            'gestoria' => $this->calculator->gestoriaByProvince(),
            'transportPresets' => $this->calculator->transportPresets(),
        ]);
    }

    public function store(StoreImportCalculationRequest $request): JsonResponse|RedirectResponse
    {
        $data = $request->validated();

        // Si hay una URL de scraping, creamos el registro y lanzamos el Job
        if ($request->has('scrape_url')) {
            $calculation = ImportCalculation::create([
                'user_id' => $request->user()->id,
                'label' => $data['label'] ?? null,
                'brand' => $data['brand'] ?? null,
                'model' => $data['model'] ?? null,
                'year' => $data['year'] ?? null,
                'purchase_price' => $data['purchase_price'] ?? 0,
                'co2_emissions' => $data['co2_emissions'] ?? null,
                'is_new' => $data['is_new'] ?? false,
                'province' => $data['province'] ?? 'madrid',
                'locality' => $data['locality'] ?? null,
                'origin_location' => $data['origin_location'] ?? null,
                'transport_mode' => $data['transport_mode'] ?? 'truck',
                'transport_km' => $data['transport_km'] ?? null,
                'scrape_status' => 'pending',
            ]);

            ScrapeVehicleJob::dispatch($calculation->id, $request->scrape_url);

            Log::info('[ImportCalculation] Job dispatched for scraping', [
                'calculation_id' => $calculation->id,
                'url' => $request->scrape_url,
            ]);

            if ($request->wantsJson() || $request->header('X-Inertia-Modal')) {
                return response()->json([
                    'calculation' => $calculation,
                    'status' => 'processing',
                ]);
            }

            return back()->with('success', 'La extracción ha comenzado. Verás los datos en unos momentos.');
        }

        // Cálculo manual tradicional
        $result = $this->calculator->calculate($data);
        $market = $this->market->compare($result['input'] + $result['summary']);
        $opportunity = $this->score->score($result, $market);

        $calculation = ImportCalculation::create([
            'user_id' => $request->user()->id,
            'label' => $data['label'] ?? null,
            'brand' => $data['brand'] ?? null,
            'model' => $data['model'] ?? null,
            'year' => $data['year'] ?? null,
            'purchase_price' => $data['purchase_price'],
            'co2_emissions' => $data['co2_emissions'] ?? null,
            'is_new' => $data['is_new'] ?? false,
            'province' => $data['province'] ?? 'madrid',
            'locality' => $data['locality'] ?? null,
            'origin_location' => $data['origin_location'] ?? null,
            'transport_mode' => $data['transport_mode'] ?? 'truck',
            'transport_km' => $result['transport']['distance_km'],
            'catalog_price_estimated' => $result['fiscal']['catalog_price_estimated'],
            'fiscal_value' => $result['fiscal']['fiscal_value'],
            'depreciation_factor' => $result['fiscal']['depreciation_factor'],
            'iedmt_amount' => $result['iedmt']['amount'],
            'iedmt_rate' => $result['iedmt']['rate_percent'] / 100,
            'tax_type' => $result['tax']['type'],
            'tax_rate' => $result['tax']['rate_percent'] / 100,
            'tax_amount' => $result['tax']['amount'],
            'ivtm_amount' => $result['ivtm']['amount'],
            'homologation_cost' => $result['homologation']['amount'],
            'transport_cost' => $result['transport']['amount'],
            'seguro_cost' => $result['seguro']['amount'],
            'fixed_costs_total' => $result['fixed_costs']['subtotal'],
            'estimated_days' => $result['summary']['estimated_days'],
            'market_avg_price' => $market['aggregated']['avg_price'],
            'market_comparison' => $market,
            'opportunity_score' => $opportunity['score'],
            'total_taxes' => $result['summary']['total_taxes'],
            'total_landed' => $result['summary']['total_landed'],
            'breakdown' => $result + ['market' => $market, 'opportunity' => $opportunity],
        ]);

        if ($request->wantsJson() || $request->header('X-Inertia-Modal')) {
            return response()->json([
                'calculation' => $this->transform($calculation->fresh()),
            ]);
        }

        return back()->with('success', 'Cálculo guardado correctamente.');
    }

    public function preview(Request $request): JsonResponse
    {
        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:120'],
            'brand' => ['nullable', 'string', 'max:80'],
            'model' => ['nullable', 'string', 'max:120'],
            'year' => ['nullable', 'integer', 'min:1980', 'max:'.(date('Y') + 1)],
            'purchase_price' => ['required', 'numeric', 'min:1'],
            'co2_emissions' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'is_new' => ['nullable', 'boolean'],
            'province' => ['nullable', 'string'],
            'locality' => ['nullable', 'string', 'max:120'],
            'origin_location' => ['nullable', 'string', 'max:60'],
            'transport_mode' => ['nullable', 'string', 'in:self,truck'],
            'transport_km' => ['nullable', 'integer', 'min:100', 'max:5000'],
            'transport_cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        $purchasePrice = (float) $data['purchase_price'];
        if ($purchasePrice <= 0) {
            return response()->json([
                'message' => 'El precio de compra es obligatorio.',
            ], 422);
        }

        $result = $this->calculator->calculate($data);
        $comparison = $this->comparison->compare($result['input'] + $result['summary']);
        $market = $this->market->compare($result['input'] + $result['summary']);
        $opportunity = $this->score->score($result, $market);
        $gestoriaInfo = $this->gestoria->forProvince(
            $data['province'] ?? 'madrid',
            $data['locality'] ?? null
        );
        $itvStations = $this->gestoria->itvStationsNear(
            $data['province'] ?? 'madrid',
            $data['locality'] ?? null
        );

        return response()->json([
            'result' => $result,
            'comparison' => $comparison,
            'market' => $market,
            'opportunity' => $opportunity,
            'gestoria' => $gestoriaInfo,
            'itv_stations' => $itvStations,
        ]);
    }

    public function show(ImportCalculation $calculation): JsonResponse
    {
        abort_unless($calculation->user_id === auth()->id(), 403);

        return response()->json([
            'calculation' => $this->transform($calculation),
        ]);
    }

    public function destroy(Request $request, ImportCalculation $calculation): RedirectResponse
    {
        abort_unless($calculation->user_id === $request->user()->id, 403);
        $calculation->delete();

        return back()->with('success', 'Cálculo eliminado.');
    }

    private function transform(ImportCalculation $calc): array
    {
        return [
            'id' => $calc->id,
            'label' => $calc->label,
            'display_name' => $calc->display_name,
            'brand' => $calc->brand,
            'model' => $calc->model,
            'year' => $calc->year,
            'purchase_price' => (float) $calc->purchase_price,
            'co2_emissions' => $calc->co2_emissions,
            'is_new' => $calc->is_new,
            'province' => $calc->province,
            'locality' => $calc->locality,
            'origin_location' => $calc->origin_location,
            'transport_mode' => $calc->transport_mode,
            'transport_km' => $calc->transport_km,
            'fiscal_value' => (float) $calc->fiscal_value,
            'iedmt_amount' => (float) $calc->iedmt_amount,
            'tax_type' => $calc->tax_type,
            'tax_amount' => (float) $calc->tax_amount,
            'ivtm_amount' => (float) $calc->ivtm_amount,
            'homologation_cost' => (float) $calc->homologation_cost,
            'transport_cost' => (float) $calc->transport_cost,
            'seguro_cost' => (float) ($calc->seguro_cost ?? 0),
            'fixed_costs_total' => (float) ($calc->fixed_costs_total ?? 0),
            'estimated_days' => $calc->estimated_days,
            'market_avg_price' => $calc->market_avg_price ? (float) $calc->market_avg_price : null,
            'market_comparison' => $calc->market_comparison,
            'opportunity_score' => $calc->opportunity_score,
            'total_taxes' => (float) $calc->total_taxes,
            'total_landed' => (float) $calc->total_landed,
            'breakdown' => $calc->breakdown,
            'created_at' => $calc->created_at?->format('Y-m-d H:i'),
            'scrape_status' => $calc->scrape_status,
            'scraped_data' => $calc->scraped_data,
            'scrape_error' => $calc->scrape_error,
        ];
    }

    public function scrapeMobileDe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
        ]);

        $url = $data['url'];

        // Modo demo: URLs de ejemplo para pruebas
        if (str_contains($url, 'demo') || str_contains($url, 'example')) {
            return response()->json([
                'success' => true,
                'data' => $this->demoData(),
            ]);
        }

        try {
            $scraped = $this->scraper->scrape($url);

            return response()->json([
                'success' => true,
                'data' => $scraped,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    private function demoData(): array
    {
        return [
            'brand' => 'BMW',
            'model' => '320i',
            'title' => 'BMW 320i 2019',
            'price_eur' => 18500,
            'year' => 2019,
            'mileage_km' => 125000,
            'co2_emissions' => 160,
            'fuel_type' => 'gasoline',
            'power_kw' => 130,
            'engine_cc' => 1998,
            'transmission' => 'automatic',
            'seller_type' => 'dealer',
            'location' => 'Munich, DE',
            'images' => [],
        ];
    }
}
