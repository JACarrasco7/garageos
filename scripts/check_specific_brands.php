<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$db = app(App\Services\EnhancedVehicleDatabase::class)->getDatabase();

$brands = ['Tesla', 'Porsche', 'Lexus', 'Jaguar', 'Land Rover', 'Alfa Romeo', 'Lancia', 'DS', 'Suzuki', 'Chrysler', 'Dodge', 'Ram'];

foreach ($brands as $brand) {
    if (isset($db[$brand])) {
        echo "$brand: " . implode(', ', array_keys($db[$brand])) . "\n";
    } else {
        echo "$brand: NOT FOUND\n";
    }
}
