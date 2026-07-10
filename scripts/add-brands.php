<?php

$mainPath = __DIR__ . '/../database/json/vehicle_database.json';
$detailsPath = __DIR__ . '/../database/json/vehicle_dataset_details.json';

$mainDb = json_decode(file_get_contents($mainPath), true);
$details = json_decode(file_get_contents($detailsPath), true);

// Add Seat, Renault, Peugeot to main database
foreach (['Seat', 'Renault', 'Peugeot'] as $brand) {
    if (isset($details[$brand])) {
        $mainDb[$brand] = [];
        foreach ($details[$brand] as $modelName => $modelDetails) {
            $mainDb[$brand][$modelName] = [
                'name' => $modelName,
                'description' => $modelName . ' - ' . $brand . ' model',
                'generations' => [],
            ];
            
            // Extract generation names from emissions_data
            foreach ($modelDetails['emissions_data'] as $genName => $engines) {
                $mainDb[$brand][$modelName]['generations'][] = [
                    'name' => $genName,
                    'engines' => array_map(function($engine) {
                        $parts = explode(' ', $engine);
                        return [
                            'displacement' => $parts[0] ?? '',
                            'fuel_type' => $parts[1] ?? '',
                            'power_range' => [80, 120],
                        ];
                    }, array_keys($engines)),
                    'colors' => $modelDetails['colors'][$genName] ?? [],
                    'prices' => $modelDetails['prices'][$genName] ?? [],
                ];
            }
        }
    }
}

file_put_contents($mainPath, json_encode($mainDb, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo "✅ Added Seat, Renault, Peugeot to database\n";