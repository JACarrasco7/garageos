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

                            // Match engine: "1.4 TSI" contains "1.4" and "TSI"
                            // Or "1.2" matches "1.2 Petrol" when fuel_type is Petrol/Diesel
                            $engineName = str_replace(' ', '', $detailEngine);
                            $engineFuelNormalized = str_replace(' ', '', $engineFuel);

                            // Check if displacement matches and fuel type matches (or is generic)
                            $displacementMatches = str_contains($engineName, $engineDisplacement);
                            $fuelMatches = str_contains($engineName, $engineFuelNormalized) ||
                                ($engineFuelNormalized === 'Petrol' && !str_contains($engineName, 'Diesel') && !str_contains($engineName, 'Hybrid')) ||
                                ($engineFuelNormalized === 'Diesel' && str_contains($engineName, 'Diesel')) ||
                                ($engineFuelNormalized === 'Hybrid' && str_contains($engineName, 'Hybrid'));

                            if ($displacementMatches && $fuelMatches) {
                                $engine['emissions'] = $emissionData['co2_gkm'] ?? null;
                                $engine['consumption'] = $emissionData['consumption_lp100km'] ?? null;
                                $engine['eco_label'] = $emissionData['eco_label'] ?? null;
                                $engine['euro_standard'] = $emissionData['euro_standard'] ?? null;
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