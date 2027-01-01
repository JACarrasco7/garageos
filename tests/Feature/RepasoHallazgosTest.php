<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

test('S7: la pantalla de escanear factura y sus rutas ya no existen', function () {
    expect(Route::has('billing.invoices.scan.create'))->toBeFalse()
        ->and(Route::has('billing.invoices.scan.store'))->toBeFalse()
        ->and(File::exists(resource_path('js/Pages/Billing/InvoiceScan.vue')))->toBeFalse()
        ->and(File::exists(app_path('Modules/Billing/Services/InvoiceOcrService.php')))->toBeFalse();
});

test('F22: el codigo muerto retirado no vuelve al proyecto', function () {
    $removed = [
        app_path('Services/FcmService.php'),
        app_path('Services/EnhancedVehicleDatabase.php'),
        app_path('Services/WikipediaVehicleScraper.php'),
        app_path('Services/VehicleDatasetService.php'),
        app_path('Services/ScraperAPIService.php'),
        app_path('Http/Controllers/VehicleDatabaseController.php'),
        config_path('vehicle-database.php'),
        config_path('firebase.php'),
    ];

    foreach ($removed as $path) {
        expect(File::exists($path))->toBeFalse($path);
    }

    expect(collect(Route::getRoutes()->getRoutes())->contains(
        fn ($route) => str_starts_with($route->uri(), 'api/database'),
    ))->toBeFalse();
});

test('S11: la cabecera con sesion no se sale en movil', function () {
    $header = File::get(resource_path('js/Components/WebHeader.vue'));
    $pageHeader = File::get(resource_path('js/Components/PageHeader.vue'));

    expect($header)
        ->toContain('<PageHeader>')
        ->toContain('min-w-0 truncate')
        ->toContain('md:hidden');

    expect($pageHeader)
        ->toContain('flex min-w-0 items-start gap-2')
        ->toContain('min-w-0 flex-1')
        ->toContain('flex shrink-0 items-center gap-1');
});
