<?php

/*
|--------------------------------------------------------------------------
| Opciones que apagan partes de la app sin borrar código
|--------------------------------------------------------------------------
|
| Mercado, Importar y Proveedores están aparcados. Sus rutas siguen
| protegidas y funcionando; solo se ocultan del menú hasta que se enciendan
| aquí (o con FEATURES_*_ENABLED=true en el .env del servidor).
|
*/

return [
    'market_enabled' => (bool) env('FEATURES_MARKET_ENABLED', false),
    'import_enabled' => (bool) env('FEATURES_IMPORT_ENABLED', false),
    'providers_enabled' => (bool) env('FEATURES_PROVIDERS_ENABLED', false),
];
