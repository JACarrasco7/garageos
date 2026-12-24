<?php
$mainDb = json_decode(file_get_contents("database/json/vehicle_database.json"), true);
$specs = json_decode(file_get_contents("database/json/volkswagen_technical_specs.json"), true);

echo "Golf Mk5 engines:\n";
foreach ($mainDb['Volkswagen']['Golf']['generations'][4]['engines'] as $e) {
    echo "  - {$e['displacement']} {$e['fuel_type']} (spec: {$e['displacement']}" . str_replace(' ', '', $e['fuel_type']) . ")\n";
}

echo "\nSpecs torque keys for Golf Mk5:\n";
foreach ($specs['Volkswagen']['Golf']['technical_specs']['Mk5']['torque'] as $k => $v) {
    echo "  - $k\n";
}
