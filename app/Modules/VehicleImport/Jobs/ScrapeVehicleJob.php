<?php

namespace App\Modules\VehicleImport\Jobs;

use App\Modules\VehicleImport\Models\ImportCalculation;
use App\Modules\VehicleImport\Services\IedmtCalculatorService;
use App\Modules\VehicleImport\Services\MarketAggregatorService;
use App\Modules\VehicleImport\Services\MobileDeScraperService;
use App\Modules\VehicleImport\Services\OpportunityScoreService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ScrapeVehicleJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private readonly int $calculationId,
        private readonly string $url
    ) {}

    public function handle(
        MobileDeScraperService $scraper,
        IedmtCalculatorService $calculator,
        MarketAggregatorService $market,
        OpportunityScoreService $score,
    ): void {
        Log::info('[ScrapeVehicleJob] Starting job', [
            'calculation_id' => $this->calculationId,
            'url' => $this->url,
        ]);

        $calculation = ImportCalculation::find($this->calculationId);

        if (! $calculation) {
            return;
        }

        try {
            $calculation->update(['scrape_status' => 'processing']);

            Log::info('[ScrapeVehicleJob] Calling scraper service', ['url' => $this->url]);
            $data = $scraper->scrape($this->url);
            Log::info('[ScrapeVehicleJob] Scraper returned data', [
                'calculation_id' => $this->calculationId,
                'data' => $data,
            ]);

            // Calcular impuestos con los datos scrapeados
            $purchasePrice = $data['price_eur'] ?? $calculation->purchase_price;
            if ($purchasePrice <= 0) {
                Log::warning('[ScrapeVehicleJob] Invalid purchase price', [
                    'calculation_id' => $this->calculationId,
                    'price' => $purchasePrice,
                    'scraped_data' => $data,
                ]);
                throw new \InvalidArgumentException('El scraping no devolvió precio válido.');
            }

            $result = $calculator->calculate([
                'brand' => $data['brand'] ?? $calculation->brand,
                'model' => $data['model'] ?? $calculation->model,
                'year' => $data['year'] ?? $calculation->year,
                'co2_emissions' => $data['co2_emissions'] ?? $calculation->co2_emissions,
                'purchase_price' => $purchasePrice,
                'is_new' => $calculation->is_new,
                'province' => $calculation->province,
            ]);

            // Actualizar todo el registro de una vez
            $calculation->update([
                'brand' => $data['brand'] ?? $calculation->brand,
                'model' => $data['model'] ?? $calculation->model,
                'year' => $data['year'] ?? $calculation->year,
                'co2_emissions' => $data['co2_emissions'] ?? $calculation->co2_emissions,
                'purchase_price' => $data['price_eur'] ?? $calculation->purchase_price,
                'label' => $data['title'] ?? $calculation->label,
                'scrape_status' => 'completed',
                'scraped_data' => $data,
                'scrape_error' => null,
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
                'transport_km' => $result['transport']['distance_km'],
                'total_taxes' => $result['summary']['total_taxes'],
                'total_landed' => $result['summary']['total_landed'],
                'breakdown' => $result,
            ]);

            try {
                $marketData = $market->compare($result['input'] + $result['summary']);
                $opportunityData = $score->score($result, $marketData);
                $calculation->update([
                    'market_avg_price' => $marketData['aggregated']['avg_price'],
                    'market_comparison' => $marketData,
                    'opportunity_score' => $opportunityData['score'],
                    'breakdown' => $result + ['market' => $marketData, 'opportunity' => $opportunityData],
                ]);
            } catch (\Exception $e) {
                Log::warning('[ScrapeVehicleJob] Market/score failed', [
                    'calculation_id' => $this->calculationId,
                    'error' => $e->getMessage(),
                ]);
            }

            Log::info('[ScrapeVehicleJob] Job completed successfully', ['calculation_id' => $this->calculationId]);
        } catch (\Exception $e) {
            Log::error('Vehicle scraping failed', [
                'calculation_id' => $this->calculationId,
                'url' => $this->url,
                'error' => $e->getMessage(),
            ]);

            $calculation->update([
                'scrape_status' => 'failed',
                'scrape_error' => $e->getMessage(),
            ]);
        }
    }
}
