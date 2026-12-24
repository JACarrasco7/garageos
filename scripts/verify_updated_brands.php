<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$db = app(App\Services\EnhancedVehicleDatabase::class)->getDatabase();

// Check Tesla Model 3
$gen = $db['Tesla']['Model_3']['generations'][0];
echo "Tesla Model 3 Mk1:\n";
echo "  Years: " . $gen['years']['start'] . "-" . ($gen['years']['end'] ?? 'current') . "\n";
echo "  Engines: " . count($gen['engines']) . "\n";
if (count($gen['engines']) > 0) {
    $e = $gen['engines'][0];
    echo "  First engine: " . $e['displacement'] . " " . $e['fuel_type'] . " " . $e['power_range'][0] . "-" . $e['power_range'][1] . "hp\n";
    echo "  Emissions: " . $e['emissions'][0] . " g/km CO2\n";
}

// Check Porsche 911
$gen = $db['Porsche']['911']['generations'][0];
echo "\nPorsche 911 Mk1:\n";
echo "  Years: " . $gen['years']['start'] . "-" . ($gen['years']['end'] ?? 'current') . "\n";
echo "  Engines: " . count($gen['engines']) . "\n";
if (count($gen['engines']) > 0) {
    $e = $gen['engines'][0];
    echo "  First engine: " . $e['displacement'] . " " . $e['fuel_type'] . " " . $e['power_range'][0] . "-" . $e['power_range'][1] . "hp\n";
}
