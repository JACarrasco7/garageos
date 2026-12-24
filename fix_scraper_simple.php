<?php

$file = file_get_contents('app/Modules/VehicleImport/Services/MobileDeScraperService.php');

// Encontrar y reemplazar la sección problemática
$search = "if (preg_match('/<title[^>]*>([^<]+?)\\s+f[^<]*r[^<]*\\s*€/iu', \$html, \$m)) {";
$replace = "// Extraer precio del título: \"Volkswagen Golf für 12.990 €\"
        if (preg_match('/([\\d.,]+)\\s*€/u', \$html, \$priceMatch)) {
            \$data['price_eur'] = (float) str_replace(['.', ','], '', \$priceMatch[1]);
        }

        // Extraer título para marca y modelo
        if (preg_match('/<title[^>]*>([^<]+?)\\s+f[^<]*r[^<]*\\s*€/iu', \$html, \$m)) {";

$file = str_replace($search, $replace, $file);

// Eliminar el código redundante de extracción de precio
$search2 = "            \$titleText = html_entity_decode(\$m[1]);
            // Extraer precio del HTML con regex separado
            if (preg_match('/([\\d.,]+)\\s*€/u', \$html, \$priceMatch)) {
                \$priceText = \$priceMatch[1];
            } else {
                \$priceText = null;
            }

            // Precio
            if (\$priceText) {
                \$data['price_eur'] = (float) str_replace(['.', ','], '', \$priceText);
            }";

$replace2 = "            \$titleText = html_entity_decode(\$m[1]);";

$file = str_replace($search2, $replace2, $file);

file_put_contents('app/Modules/VehicleImport/Services/MobileDeScraperService.php', $file);

echo "Fixed\n";
