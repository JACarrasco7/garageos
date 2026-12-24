<?php

$file = file_get_contents('app/Modules/VehicleImport/Services/MobileDeScraperService.php');

// Añadir extracción del título y meta descripción al inicio de parseHtmlFallback
$old = "private function parseHtmlFallback(string \$html, array \$data): array
    {
        // =====================================================
        // Estrategia 1: data-testid de Key Features (más fiable)
        // =====================================================
        // Extraer precio del headlineLarge (etiqueta de precio principal)
        if (preg_match('/typography-module__luTpGq__headlineLarge[^>]*>\\s*([\\d.]+)\\s*€/i', \$html, \$m)) {";

$new = "private function parseHtmlFallback(string \$html, array \$data): array
    {
        // =====================================================
        // Estrategia 0: Título y meta descripción (más estable)
        // =====================================================
        // Extraer título: \"Volkswagen Golf für 12.990 €\" → brand, model, price
        if (preg_match('/<title[^>]*>([^<]*?)\\s*für\\s*([\\d.,]+)\\s*€/u', \$html, \$m)) {
            \$titleText = html_entity_decode(\$m[1]);
            \$priceText = \$m[2];

            // Precio
            if (\$priceText) {
                \$data['price_eur'] = (float) str_replace(['.', ','], '', \$priceText);
            }

            // Marca y modelo del título
            \$makesList = 'Volkswagen|BMW|Mercedes|Audi|Porsche|Ford|Opel|Renault|Peugeot|Citroen|Fiat|Seat|Skoda|Toyota|Honda|Nissan|Mazda|Hyundai|Kia|Mitsubishi|Subaru|Suzuki|Dacia|Mini|Smart|Jaguar|Land\\s*Rover|Volvo|Alfa\\s*Romeo|Ferrari|Lamborghini|Maserati|Bentley|Rolls\\-Royce|Aston\\s*Martin|Lexus|Infiniti|Jeep|Dodge|Chevrolet|Cadillac|Chrysler|Tesla|Polestar|Cupra|DS';
            if (preg_match('/(' . \$makesList . ')\\s+([^<]+)/iu', \$titleText, \$m2)) {
                \$data['brand'] = trim(\$m2[1]);
                \$data['model'] = trim(\$m2[2]);
            }
        }

        // Extraer de meta descripción: \"Gebrauchtfahrzeug, Unfallfrei • 137.600 km • 85 kW (116 PS) • Benzin...\"
        if (preg_match('/<meta[^>]*name=\"description\"[^>]*content=\"([^\"]*?)\"/iu', \$html, \$m)) {
            \$desc = html_entity_decode(\$m[1]);

            // Kilometraje: \"137.600 km\"
            if (preg_match('/([\\d.,]+)\\s*km/u', \$desc, \$m2)) {
                \$data['mileage_km'] = (int) str_replace(['.', ','], '', \$m2[1]);
            }

            // Potencia: \"85 kW (116 PS)\" o \"85 kW\"
            if (preg_match('/([\\d.,]+)\\s*kW/u', \$desc, \$m2)) {
                \$data['power_kw'] = (float) str_replace(',', '.', \$m2[1]);
            }

            // Combustible: \"Benzin\" o \"Diesel\"
            if (preg_match('/(Benzin|Diesel|Elektro|Hybrid|Wasserstoff)/iu', \$desc, \$m2)) {
                \$data['fuel_type'] = \$this->normalizeFuel(\$m2[1]);
            }

            // Transmisión: \"Automatik\" o \"Schaltung\"
            if (preg_match('/(Automatik|Schaltung|Manuell)/iu', \$desc, \$m2)) {
                \$data['transmission'] = \$this->normalizeTransmission(\$m2[1]);
            }

            // Año: \"05/2019\"
            if (preg_match('/(\\d{2})\\/(\\d{4})/u', \$desc, \$m2)) {
                \$data['year'] = (int) \$m2[2];
            }
        }

        // =====================================================
        // Estrategia 1: data-testid de Key Features (más fiable)
        // =====================================================
        // Extraer precio del headlineLarge (etiqueta de precio principal)
        if (preg_match('/typography-module__luTpGq__headlineLarge[^>]*>\\s*([\\d.]+)\\s*€/i', \$html, \$m)) {";

$file = str_replace($old, $new, $file);
file_put_contents('app/Modules/VehicleImport/Services/MobileDeScraperService.php', $file);

echo "Parser updated\n";
