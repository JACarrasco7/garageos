<?php

use App\Services\EnhancedVehicleDatabase;

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$database = app(EnhancedVehicleDatabase::class);

$brands = [
    'BMW', 'Mercedes-Benz', 'Audi', 'Ford', 'Opel', 'Skoda', 'Toyota', 'Honda',
    'Nissan', 'Mazda', 'Hyundai', 'Kia', 'Mitsubishi', 'Subaru', 'Volvo',
    'Lexus', 'Jaguar', 'Land Rover', 'Fiat', 'Alfa Romeo', 'Lancia', 'Citroen',
    'DS', 'Suzuki', 'Chevrolet', 'Chrysler', 'Dodge', 'Ram', 'Tesla', 'Porsche'
];

foreach ($brands as $brand) {
    echo "Processing {$brand}...\n";

    $detailsPath = database_path("json/additional_details.json");
    $specsPath = database_path("json/additional_technical_specs.json");

    if (!file_exists($detailsPath) || !file_exists($specsPath)) {
        echo "  Skipping {$brand} - files not found\n";
        continue;
    }

    $details = json_decode(file_get_contents($detailsPath), true)[$brand] ?? [];
    $specs = json_decode(file_get_contents($specsPath), true)[$brand] ?? [];

    if (empty($details)) {
        echo "  Skipping {$brand} - no details found\n";
        continue;
    }

    // Load brand file
    $brandFile = strtolower(str_replace(' ', '_', $brand)) . '.js';
    $mainDbPath = database_path("json/{$brandFile}");

    if (!file_exists($mainDbPath)) {
        echo "  Skipping {$brand} - brand file not found\n";
        continue;
    }

    $content = file_get_contents($mainDbPath);
    if (preg_match('/export default\s*(\{.*\});/s', $content, $matches)) {
        $mainDb = json_decode($matches[1], true);
    } else {
        $mainDb = json_decode($content, true);
    }

    // Integrate data
    foreach ($details as $modelName => $modelDetails) {
        if (!isset($mainDb[$brand][$modelName])) {
            continue;
        }

        // Integrate emissions
        if (isset($modelDetails['emissions_and_consumption'])) {
            $mainDb[$brand][$modelName]['emissions_and_consumption'] = $modelDetails['emissions_and_consumption'];
        }

        // Integrate colors
        if (isset($modelDetails['colors'])) {
            $mainDb[$brand][$modelName]['colors'] = $modelDetails['colors'];
        }

        // Integrate prices
        if (isset($modelDetails['prices'])) {
            $mainDb[$brand][$modelName]['prices'] = $modelDetails['prices'];
        }

        // Integrate technical specs
        if (!empty($specs)) {
            foreach ($specs as $genName => $genSpecs) {
                if (isset($mainDb[$brand][$modelName]['generations'])) {
                    foreach ($mainDb[$brand][$modelName]['generations'] as &$gen) {
                        if ($gen['name'] === $genName) {
                            $gen['torque'] = $genSpecs['torque'] ?? [];
                            $gen['transmission'] = $genSpecs['transmission'] ?? [];
                            $gen['drive_type'] = $genSpecs['drive_type'] ?? [];
                            $gen['doors'] = $genSpecs['doors'] ?? 5;
                            $gen['seats'] = $genSpecs['seats'] ?? 5;
                        }
                    }
                }
            }
        }
    }

    // Save updated database
    file_put_contents($mainDbPath, 'export default ' . json_encode($mainDb, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . ';');
    echo "  ✓ {$brand} integrated\n";
}

echo "\nAll brands processed!\n";
