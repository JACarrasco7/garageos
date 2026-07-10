<?php

namespace App\Console\Commands;

use App\Services\EnhancedVehicleDatabase;
use Illuminate\Console\Command;

class IntegrateVehicleDetails extends Command
{
    protected $signature = 'vehicles:integrate-details {brand=Volkswagen : Brand to integrate} {--file=vehicle_emissions_colors_prices : Details file (without .json)} {--specs= : Technical specs file (optional)} {--force : Force overwrite existing data}';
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

        // Load database from brand-specific JS file
        $brandFile = strtolower($brand) . '.js';
        $mainDbPath = database_path("json/{$brandFile}");
        
        if (!file_exists($mainDbPath)) {
            $this->error("❌ Brand file not found: {$mainDbPath}");
            return self::FAILURE;
        }
        
        $content = file_get_contents($mainDbPath);
        // Extract JSON from "export default ..." format
        if (preg_match('/export default\s*(\{.*\});/s', $content, $matches)) {
            $mainDb = json_decode($matches[1], true);
        } else {
            $mainDb = json_decode($content, true);
        }

        if (!isset($mainDb[$brand])) {
            $this->error("❌ Brand {$brand} not found in main database");
            return self::FAILURE;
        }

        // Load technical specs if provided
        $specsFile = $this->option('specs');
        $specsData = [];
        if ($specsFile) {
            $specsPath = database_path("json/{$specsFile}.json");
            if (file_exists($specsPath)) {
                $specsData = json_decode(file_get_contents($specsPath), true)[$brand] ?? [];
            }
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

            // Integrate technical specs
            $this->integrateTechnicalSpecs($mainDb[$brand][$modelName], $specsData[$modelName] ?? [], $force);
        }

        // Save updated database to both JS and JSON files
        $brandFile = strtolower($brand) . '.js';
        $mainDbPath = database_path("json/{$brandFile}");
        file_put_contents($mainDbPath, 'export default ' . json_encode($mainDb, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . ';');
        
        // Also update main JSON file
        $jsonPath = database_path('json/vehicle_database.json');
        $jsonContent = json_decode(file_get_contents($jsonPath), true);
        $jsonContent[$brand] = $mainDb[$brand];
        file_put_contents($jsonPath, json_encode($jsonContent, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->info("✅ Integration completed successfully!");

        return self::SUCCESS;
    }

    private function integrateTechnicalSpecs(array &$modelData, array $details, bool $force): void
    {
        $this->info("⚙️ Integrating technical specs...");

        foreach ($details['technical_specs'] ?? [] as $generation => $specs) {
            foreach ($modelData['generations'] as &$gen) {
                if ($gen['name'] === $generation) {
                    $gen['doors'] = $specs['doors'] ?? null;
                    $gen['seats'] = $specs['seats'] ?? null;

                    foreach ($gen['engines'] as &$engine) {
                        $engineDisplacement = $engine['displacement'];
                        $engineFuel = $engine['fuel_type'];
                        $engineSpec = $engineDisplacement . str_replace(' ', '', $engineFuel);

                        // Torque - exact match or generic fallback by fuel type
                        if (isset($specs['torque'][$engineSpec])) {
                            $engine['torque'] = $specs['torque'][$engineSpec];
                        } elseif (isset($specs['torque'][$engineFuel])) {
                            $engine['torque'] = $specs['torque'][$engineFuel];
                        }

                        // Transmission - exact match or generic fallback by fuel type
                        if (isset($specs['transmission'][$engineSpec])) {
                            $engine['transmission'] = $specs['transmission'][$engineSpec];
                        } elseif (isset($specs['transmission'][$engineFuel])) {
                            $engine['transmission'] = $specs['transmission'][$engineFuel];
                        }

                        // Drive type - exact match or generic fallback by fuel type
                        if (isset($specs['drive_type'][$engineSpec])) {
                            $engine['drive_type'] = $specs['drive_type'][$engineSpec];
                        } elseif (isset($specs['drive_type'][$engineFuel])) {
                            $engine['drive_type'] = $specs['drive_type'][$engineFuel];
                        }
                    }
                }
            }
        }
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