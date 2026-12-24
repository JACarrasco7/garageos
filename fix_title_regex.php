<?php

$file = file_get_contents('app/Modules/VehicleImport/Services/MobileDeScraperService.php');

// Arreglar el regex del título para capturar todo el texto antes del precio
$old = "if (preg_match('/<title[^>]*>([^<]*?)\\s*[^<]*\\s*([\\d.,]+)\\s*€/iu', \$html, \$m)) {
            \$titleText = html_entity_decode(\$m[1]);";

$new = "if (preg_match('/<title[^>]*>([^<]+?)\\s+f[^<]*r[^<]*\\s*([\\d.,]+)\\s*€/iu', \$html, \$m)) {
            \$titleText = html_entity_decode(\$m[1]);";

$file = str_replace($old, $new, $file);

file_put_contents('app/Modules/VehicleImport/Services/MobileDeScraperService.php', $file);

echo "Fixed\n";
