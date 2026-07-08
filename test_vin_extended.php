<?php
$vin = 'WVWZZZ1KZ6B182180';

// DecodeVinExtended puede dar más datos
$r = file_get_contents("https://vpic.nhtsa.dot.gov/api/vehicles/DecodeVinExtended/{$vin}?format=json");
$d = json_decode($r, true);

$found = [];
foreach ($d['Results'] as $item) {
    $v = $item['Value'] ?? '';
    $var = $item['Variable'] ?? '';
    if ($v !== '' && $v !== 'Not Applicable' && $v !== '0') {
        $found[] = "{$var} => {$v}";
    }
}
echo "=== DecodeVinExtended ({$vin}) ===\n";
echo implode("\n", $found);
echo "\n\n";

// Probar con otro VIN de Golf conocido para ver datos completos
$vin2 = 'WVWZZZ1JZ3W123456';
$r2 = @file_get_contents("https://vpic.nhtsa.dot.gov/api/vehicles/DecodeVin/{$vin2}?format=json");
if ($r2) {
    $d2 = json_decode($r2, true);
    $found2 = [];
    foreach ($d2['Results'] as $item) {
        $v = $item['Value'] ?? '';
        $var = $item['Variable'] ?? '';
        if ($v !== '' && $v !== 'Not Applicable' && $v !== '0' && !str_contains($var, 'Error')) {
            $found2[] = "{$var} => {$v}";
        }
    }
    echo "=== DecodeVin demo Golf ===\n";
    echo implode("\n", $found2);
}
