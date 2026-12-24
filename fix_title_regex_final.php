<?php

$file = file_get_contents('app/Modules/VehicleImport/Services/MobileDeScraperService.php');

// Usar un regex más simple y directo
$old = "if (preg_match('/<title[^>]*>([^<]+?)\\s+f[^<]*r[^<]*\\s*([\\d.,]+)\\s*€/iu', \$html, \$m)) {
            \$titleText = html_entity_decode(\$m[1]);
            // Extraer precio del título con regex separado
            if (preg_match('/([\\d.,]+)\\s*€/u', \$m[0], \$priceMatch)) {
                \$priceText = \$priceMatch[1];
            } else {
                \$priceText = null;
            }";

$new = "// Extraer título y precio: \"Volkswagen Golf für 12.990 €\"
        if (preg_match('/<title[^>]*>([^<]+?)\\s+f[^<]*r[^<]*\\s*€/iu', \$html, \$m)) {
            \$titleText = html_entity_decode(\$m[1]);
            // Extraer precio del HTML con regex separado
            if (preg_match('/([\\d.,]+)\\s*€/u', \$html, \$priceMatch)) {
                \$priceText = \$priceMatch[1];
            } else {
                \$priceText = null;
            }";

$file = str_replace($old, $new, $file);

file_put_contents('app/Modules/VehicleImport/Services/MobileDeScraperService.php', $file);

echo "Fixed\n";
