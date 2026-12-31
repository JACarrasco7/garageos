<?php

use App\Http\Controllers\Api\VehicleController;
use App\Modules\Vehicle\Http\Controllers\PublicVehicleController;
use App\Modules\Vehicle\Http\Controllers\VehicleApiController;
use Illuminate\Support\Facades\Route;

// Catálogo del formulario de coche: tope holgado para encadenar marcas, modelos y motores.
Route::middleware('throttle:vehicle-catalog')->group(function () {
    Route::get('/vehicles/brands', [VehicleApiController::class, 'getBrands']);
    Route::get('/vehicles/engines', [VehicleApiController::class, 'getEngines'])->name('api.vehicles.engines');
    Route::get('/vehicles/models/{brand}', [VehicleApiController::class, 'getModels']);
    Route::get('/vehicles/versions/{brand}/{model}', [VehicleApiController::class, 'getVersions']);
});

// Consulta por bastidor: tope estricto.
Route::middleware('throttle:vehicle-api')->group(function () {
    Route::get('/vehicles/decode-vin/{vin}', [VehicleApiController::class, 'decodeVin']);
});

// Rutas públicas para QR
Route::middleware('throttle:public-vehicle')->group(function () {
    Route::get('/vehicles/qr/{token}', [PublicVehicleController::class, 'showByQr']);
    Route::get('/v1/vehicles/{qr_token}', [VehicleController::class, 'show'])->name('api.vehicles.show');
    Route::get('/v1/vehicles/{qr_token}/service-pack/{type}', [VehicleController::class, 'servicePack'])->name('api.vehicles.service-pack');
});
