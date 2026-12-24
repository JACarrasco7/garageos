<?php

$file = file_get_contents('app/Modules/VehicleImport/Services/MobileDeScraperService.php');

// Actualizar el regex del título para manejar caracteres especiales
$old = "if (preg_match('/<title[^>]*>([^<]*?)\\s*für\\s*([\\d.,]+)\\s*€/u', \$html, \$m)) {";
$new = "if (preg_match('/<title[^>]*>([^<]*?)\\s*[f\\u00f6r]\\s*([\\d.,]+)\\s*€/iu', \$html, \$m)) {";

$file = str_replace($old, $new, $file);

// Actualizar el regex del meta description para manejar data-rh
$old2 = "if (preg_match('/<meta[^>]*name=\"description\"[^>]*content=\"([^\"]*?)\"/iu', \$html, \$m)) {";
$new2 = "if (preg_match('/<meta[^>]*content=\"([^\"]*?)\\s*\\"[^>]*name=\"description\"/iu', \$html, \$m)) {
            if (!\$m) {
                // Intentar con data-rh primero
                preg_match('/<meta[^>]*data-rh=\"true\"[^>]*content=\"([^\"]*?)\"/iu', \$html, \$m);
            }
            // También intentar con og:description
            if (!\$m) {
                preg_match('/<meta[^>]*property=\"og:description\"[^>]*content=\"([^\"]*?)\"/iu', \$html, \$m);
            }";

$file = str_replace($old2, $new2, $file);

file_put_contents('app/Modules/VehicleImport/Services/MobileDeScraperService.php', $file);

echo "Parser updated\n";
