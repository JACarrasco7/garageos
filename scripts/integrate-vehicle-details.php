<?php

$detailsPath = __DIR__ . '/../database/json/vehicle_dataset_details.json';
$mainPath = __DIR__ . '/../database/json/vehicle_database.json';

$details = json_decode(file_get_contents($detailsPath), true);
$mainDb = json_decode(file_get_contents($mainPath), true);

if (!$details || !$mainDb) {
    echo "❌ Error loading JSON files\n";
    exit(1);
}

$updated = false;

foreach ($details as $brandName => $models) {
    if (!isset($mainDb[$brandName])) {
        continue;
    }

    foreach ($models as $modelName => $modelDetails) {
        if (!isset($mainDb[$brandName][$modelName])) {
            continue;
        }

        foreach ($mainDb[$brandName][$modelName]['generations'] as &$generation) {
            $genName = $generation['name'];

            // Add emissions
            if (isset($modelDetails['emissions_data'][$genName])) {
                foreach ($generation['engines'] as &$engine) {
                    foreach ($modelDetails['emissions_data'][$genName] as $detailKey => $emission) {
                        if (str_contains($detailKey, $engine['displacement']) &&
                            str_contains($detailKey, $engine['fuel_type'])) {
                            $engine['emissions'] = $emission;
                            $updated = true;
                        }
                    }
                }
            }

            // Add colors
            if (isset($modelDetails['colors'][$genName])) {
                $generation['colors'] = $modelDetails['colors'][$genName];
                $updated = true;
            }

            // Add prices
            if (isset($modelDetails['prices'][$genName])) {
                $generation['prices'] = $modelDetails['prices'][$genName];
                $updated = true;
            }

            // Add depreciation
            if (isset($modelDetails['depreciation'][$genName])) {
                $generation['depreciation'] = $modelDetails['depreciation'][$genName];
                $updated = true;
            }
        }
    }
}

if ($updated) {
    file_put_contents($mainPath, json_encode($mainDb, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    echo "✅ Dataset integrated successfully\n";
} else {
    echo "⚠️ No updates made\n";
}
