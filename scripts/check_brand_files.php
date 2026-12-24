<?php

$files = glob('database/json/*.js');
echo "Checking brand files...\n";

foreach ($files as $file) {
    $name = basename($file, '.js');
    if ($name !== 'vehicle_database' && $name !== 'vehicle_emissions_colors_prices') {
        $content = file_get_contents($file);
        $data = json_decode($content, true);
        if ($data === null) {
            echo "$name: ERROR - Invalid JSON\n";
        } else {
            echo "$name: " . count($data) . " models\n";
        }
    }
}
