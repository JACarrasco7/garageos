<?php
$vin = 'WVWZZZ1KZ6B182180';
$r = file_get_contents("https://vpic.nhtsa.dot.gov/api/vehicles/DecodeVin/{$vin}?format=json");
$d = json_decode($r, true);
echo "=== TODOS LOS DATOS NHTSA PARA VIN: {$vin} ===\n\n";
foreach ($d['Results'] as $item) {
    $v = $item['Value'] ?? '';
    $var = $item['Variable'] ?? '';
    if ($v !== '' && $v !== 'Not Applicable' && $v !== '0') {
        echo "{$var} => {$v}\n";
    }
}
