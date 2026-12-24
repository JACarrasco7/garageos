<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$db = app(App\Services\EnhancedVehicleDatabase::class)->getDatabase();

$totalModels = 0;
foreach ($db as $brand => $models) {
    $totalModels += count($models);
}

echo "Total marcas: " . count($db) . "\n";
echo "Total modelos: " . $totalModels . "\n";
echo "Marcas: " . implode(", ", array_keys($db)) . "\n";
