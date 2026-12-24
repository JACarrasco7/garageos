<?php

$f = file_get_contents('app/Modules/VehicleImport/Services/MobileDeScraperService.php');

// Reemplazar la condición de validación
$old = '$data[\'price_eur\'] === null && $data[\'brand\'] === null && $data[\'year\'] === null';
$new = '$data[\'price_eur\'] === null || $data[\'brand\'] === null';

$f = str_replace($old, $new, $f);

file_put_contents('app/Modules/VehicleImport/Services/MobileDeScraperService.php', $f);

echo "OK\n";
