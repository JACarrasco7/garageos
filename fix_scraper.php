<?php

$file = file_get_contents('app/Modules/VehicleImport/Services/MobileDeScraperService.php');

$old = "// Si tras parsear no hay datos útiles, saltar a siguiente estrategia
                if (\$data['price_eur'] === null && \$data['brand'] === null && \$data['year'] === null) {";

$new = "// Forzar fallo si no hay precio o marca (aunque el año se encuentre)
                if (\$data['price_eur'] === null || \$data['brand'] === null) {";

$file = str_replace($old, $new, $file);
file_put_contents('app/Modules/VehicleImport/Services/MobileDeScraperService.php', $file);

echo "Done\n";
