<?php

namespace App\Console\Commands;

use App\Services\EnhancedVehicleDatabase;
use Illuminate\Console\Command;

class IntegrateVehicleDetails extends Command
{
    protected $signature = 'vehicles:integrate-details {brand=Volkswagen : Brand to integrate} {--file=vehicle_emissions_colors_prices : Details file (without .json)} {--force : Force overwrite existing data}';
    protected $description = 'Integrate detailed vehicle data (emissions, colors, prices) into main dataset';

    private EnhancedVehicleDatabase $database;

    public function __construct(EnhancedVehicleDatabase $database)
    {
        parent::__construct();
        $this->database = $database;
    }

    public function handle(): int
    {
        $brand = $this->argument('brand');
        $force = $this->option('force');

        $this->info("🔄 Integrating detailed vehicle data...");
        $this->info("📋 Brand: {$brand}");

        $detailsPath = database_path("json/{$this->option('file')}.json");

        if (!file_exists($detailsPath)) {
            $this->error("❌ Details file not found: {$detailsPath}");
            return self::FAILURE;
        }

        $details = json_decode(file_get_contents($detailsPath), true);

        if (!isset($details[$brand])) {
            $this->error("❌ Brand {$brand} not found in details file");
            return self::FAILURE;
        }

        $mainDb = $this->database->getDatabase();

        if (!isset($mainDb[$brand])) {
            $this->error("❌ Brand {$brand} not found in main database");
            return self::FAILURE;
        }

        // Integrate per model
        foreach ($details[$brand] as $modelName => $modelDetails) {
            if (!isset($mainDb[$brand][$modelName])) {
                $this->warn("⚠️ Model {$modelName} not found in main database, skipping...");
                continue;
            }

            $this->info("📦 Processing model: {$modelName}");

            // Integrate emissions data
            $this->integrateEmissions($mainDb[$brand][$modelName], $modelDetails, $force);

            // Integrate colors
            $this->integrateColors($mainDb[$brand][$modelName], $modelDetails, $force);

            // Integrate prices
            $this->integratePrices($mainDb[$brand][$modelName], $modelDetails, $force);
        }

        // Save updated database
        $mainDbPath = database_path('json/vehicle_database.json');
        file_put_contents($mainDbPath, json_encode($mainDb, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->info("✅ Integration completed successfully!");

        return self::SUCCESS;
    }

    private function integrateEmissions(array &$modelData, array $details, bool $force): void
    {
        $this->info("📊 Integrating emissions data...");

        foreach ($details['emissions_and_consumption'] ?? [] as $generation => $engines) {
            foreach ($modelData['generations'] as &$gen) {
                if ($gen['name'] === $generation) {
                    foreach ($gen['engines'] as &$engine) {
                        foreach ($engines as $detailEngine => $emissionData) {
                            $engineDisplacement = $engine['displacement'];
                            $engineFuel = $engine['fuel_type'];

                            // Create normalized engine name from details: "1.4 TSI" -> "1.4TSI"
                            $detailEngineNormalized = str_replace(' ', '', $detailEngine);
                            
                            // Create normalized engine spec from database: "1.4" + "TSI" -> "1.4TSI"
                            $engineSpec = $engineDisplacement . str_replace(' ', '', $engineFuel);

                            // Exact match: displacement + fuel_type
                            if ($detailEngineNormalized === $engineSpec) {
                                $engine['emissions'] = $emissionData['co2_gkm'] ?? null;
                                $engine['consumption'] = $emissionData['consumption_lp100km'] ?? null;
                                $engine['eco_label'] = $emissionData['eco_label'] ?? null;
                                $engine['euro_standard'] = $emissionData['euro_standard'] ?? null;
                                continue; // Skip to next engine once matched
                            }

                            // Generic match for Petrol/Diesel: check if displacement matches
                            if (in_array($engineFuel, ['Petrol', 'Diesel']) && 
                                str_contains($detailEngineNormalized, $engineDisplacement)) {
                                $engine['emissions'] = $emissionData['co2_gkm'] ?? null;
                                $engine['consumption'] = $emissionData['consumption_lp100km'] ?? null;
                                $engine['eco_label'] = $emissionData['eco_label'] ?? null;
                                $engine['euro_standard'] = $emissionData['euro_standard'] ?? null;
                                continue; // Skip to next engine once matched
                            }
                        }
                    }
                }
            }
        }
    }

    private function integrateColors(array &$modelData, array $details, bool $force): void
    {
        $this->info("🎨 Integrating colors...");

        foreach ($details['colors'] ?? [] as $generation => $colors) {
            foreach ($modelData['generations'] as &$gen) {
                if ($gen['name'] === $generation) {
                    $gen['colors'] = $colors;
                }
            }
        }
    }

    private function integratePrices(array &$modelData, array $details, bool $force): void
    {
        $this->info("💰 Integrating prices...");

        foreach ($details['prices'] ?? [] as $generation => $prices) {
            foreach ($modelData['generations'] as &$gen) {
                if ($gen['name'] === $generation) {
                    $gen['prices'] = $prices;
                }
            }
        }
    }
}