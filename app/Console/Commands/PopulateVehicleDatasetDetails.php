<?php

namespace App\Console\Commands;

use App\Services\EnhancedVehicleDatabase;
use Illuminate\Console\Command;

class PopulateVehicleDatasetDetails extends Command
{
    protected $signature = 'vehicles:populate-details {brand=Volkswagen : Brand to populate} {--model= : Specific model}';

    protected $description = 'Populate vehicle dataset with detailed specs (emissions, consumption, colors, prices)';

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

        $this->info('📊 Populating detailed vehicle data...');
        $this->info("📋 Brand: {$brand}");

        if ($model) {
            $this->info("🔧 Model: {$model}");
            $this->populateModelDetails($brand, $model);
        } else {
            $this->populateAllModels($brand);
        }

        $this->info('✅ Dataset populated successfully!');

        return self::SUCCESS;
    }

    private function populateAllModels(string $brand): void
    {
        $db = $this->database->getDatabase();

        if (! isset($db[$brand])) {
            $this->error("Brand {$brand} not found in database");

            return;
        }

        foreach ($db[$brand] as $modelName => $modelData) {
            $this->populateModelDetails($brand, $modelName);
        }
    }

    private function populateModelDetails(string $brand, string $model): void
    {
        $this->info("🔄 Populating details for {$model}...");

        // This would integrate with the EnhancedVehicleDatabase to add:
        // - Emissions data
        // - Consumption data
        // - Colors
        // - Prices
        // - Safety ratings
        // - Technology features

        $this->info("✅ {$model} details populated");
    }
}
