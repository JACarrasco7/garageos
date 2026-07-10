<?php

namespace App\Console\Commands;

use App\Services\EnhancedVehicleDatabase;
use Illuminate\Console\Command;

class ScrapeVehicleDataFromWikipedia extends Command
{
    protected $signature = 'vehicles:scrape-wikipedia {brand=Volkswagen : Brand name to scrape} {--model= : Specific model to scrape}';
    protected $description = 'Build comprehensive vehicle database from curated data';

    private EnhancedVehicleDatabase $database;

    public function __construct(EnhancedVehicleDatabase $database)
    {
        parent::__construct();
        $this->database = $database;
    }

    public function handle(): int
    {
        $brand = $this->argument('brand');
        $model = $this->option('model');

        $this->info("🚗 Building comprehensive vehicle database...");
        $this->info("📋 Brand: {$brand}");

        if ($model) {
            $this->info("🔧 Model: {$model}");
        }

        try {
            if ($brand === 'Volkswagen') {
                $this->buildVolkswagenDatabase();
            } else {
                $this->error("❌ Brand '{$brand}' not supported yet. Only Volkswagen is available.");
                return self::FAILURE;
            }

            $this->newLine();
            $this->info("✅ Database built successfully!");
            $this->info("📁 Database saved to: database/json/*.js (brand-specific files)");

            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error("❌ Error during database building: {$e->getMessage()}");
            return self::FAILURE;
        }
    }

    private function buildVolkswagenDatabase(): void
    {
        $this->info("🔄 Building Volkswagen database...");

        $data = $this->database->getDatabase();
        $this->database->saveDatabase();

        $this->displayStatistics($data);
    }

    private function displayStatistics(array $data): void
    {
        $this->newLine();
        $this->info("📊 DATABASE STATISTICS:");

        if (isset($data['Volkswagen'])) {
            $vwData = $data['Volkswagen'];
            $modelCount = count($vwData);
            $totalGenerations = 0;
            $totalEngines = 0;
            $totalTrims = 0;
            $totalTypeCodes = 0;

            foreach ($vwData as $model => $modelData) {
                $totalGenerations += count($modelData['generations'] ?? []);
                $totalEngines += $this->countEngines($modelData);
                $totalTrims += $this->countTrims($modelData);
                $totalTypeCodes += $this->countTypeCodes($modelData);
            }

            $this->info("   🚗 Models: {$modelCount}");
            $this->info("   📅 Generations: {$totalGenerations}");
            $this->info("   ⚙️  Engines: {$totalEngines}");
            $this->info("   🏷️  Trim levels: {$totalTrims}");
            $this->info("   🔢 Type codes: {$totalTypeCodes}");
        }

        $this->newLine();
        $this->showExampleData($data);
    }

    private function countEngines(array $modelData): int
    {
        $count = 0;
        foreach ($modelData['generations'] ?? [] as $gen) {
            $count += count($gen['engines'] ?? []);
        }
        return $count;
    }

    private function countTrims(array $modelData): int
    {
        $count = 0;
        foreach ($modelData['generations'] ?? [] as $gen) {
            $count += count($gen['trims'] ?? []);
        }
        return $count;
    }

    private function countTypeCodes(array $modelData): int
    {
        $count = 0;
        foreach ($modelData['generations'] ?? [] as $gen) {
            $count += count($gen['type_codes'] ?? []);
        }
        return $count;
    }

    private function showExampleData(array $data): void
    {
        $this->info("📝 EXAMPLE - Volkswagen Golf Mk5:");

        if (isset($data['Volkswagen']['Golf']['generations'][4])) {
            $golfMk5 = $data['Volkswagen']['Golf']['generations'][4];

            $this->info("   Years: {$golfMk5['years']['start']} - {$golfMk5['years']['end']}");
            $this->info("   Platform: {$golfMk5['platforms'][0]}");
            $this->info("   Type codes: " . implode(', ', $golfMk5['type_codes']));
            $this->info("   Trims: " . implode(', ', array_slice($golfMk5['trims'], 0, 8)));

            $this->info("   Engines (sample):");
            foreach (array_slice($golfMk5['engines'], 0, 5) as $engine) {
                $powerRange = $engine['power_range'][0] . '-' . $engine['power_range'][1];
                $this->info("      - {$engine['displacement']}L {$engine['fuel_type']} ({$powerRange} CV)");
            }
        }

        $this->newLine();
        $this->info("🔒 VALIDATION - Corrado engine restrictions:");

        if (isset($data['Volkswagen']['Corrado']['validation_rules'])) {
            $rules = $data['Volkswagen']['Corrado']['validation_rules'];
            $this->info("   Max displacement: {$rules['max_displacement']}L");
            $this->info("   Invalid combinations:");

            foreach ($rules['invalid_combinations'] as $combo) {
                $this->info("      - {$combo['displacement']}L {$combo['fuel_type']} (NOT ALLOWED)");
            }

            $this->info("   Note: {$data['Volkswagen']['Corrado']['special_notes']}");
        }
    }
}
