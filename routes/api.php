<?php

use App\Http\Controllers\Api\VehicleController;
use App\Http\Controllers\VehicleDatabaseController;
use App\Modules\Vehicle\Http\Controllers\PublicVehicleController;
use App\Modules\Vehicle\Http\Controllers\VehicleApiController;
use Illuminate\Support\Facades\Route;

// Vehicle database API endpoints (curated data)
Route::get('/database/brands', [VehicleDatabaseController::class, 'getBrands']);
Route::get('/database/{brand}/models', [VehicleDatabaseController::class, 'getModels']);
Route::get('/database/{brand}/{model}/generations', [VehicleDatabaseController::class, 'getGenerations']);
Route::get('/database/{brand}/{model}/{generation}/engines', [VehicleDatabaseController::class, 'getEngines']);
Route::get('/database/{brand}/{model}/{generation}/trims', [VehicleDatabaseController::class, 'getTrims']);
Route::get('/database/{brand}/{model}/{generation}/type-codes', [VehicleDatabaseController::class, 'getTypeCodes']);
Route::get('/database/{brand}/{model}/data', [VehicleDatabaseController::class, 'getModelData']);
Route::get('/database/{brand}/{model}/manuals', [VehicleDatabaseController::class, 'getManuals']);
Route::get('/database/{brand}/common-trims', [VehicleDatabaseController::class, 'getCommonTrims']);
Route::get('/database/{brand}/all-engines', [VehicleDatabaseController::class, 'getAllEngines']);
Route::post('/database/{brand}/{model}/validate-engine', [VehicleDatabaseController::class, 'validateEngine']);

// Vehicle API endpoints (external data)
Route::get('/vehicles/brands', [VehicleApiController::class, 'getBrands']);
Route::get('/vehicles/models/{brand}', [VehicleApiController::class, 'getModels']);
Route::get('/vehicles/versions/{brand}/{model}', [VehicleApiController::class, 'getVersions']);
Route::get('/vehicles/decode-vin/{vin}', [VehicleApiController::class, 'decodeVin']);
Route::get('/vehicles/spanish-specs/{brand}/{model}/{year}', [VehicleApiController::class, 'getSpanishSpecs']);

// Rutas públicas para QR
Route::middleware('throttle:30,1')->group(function () {
    Route::get('/vehicles/qr/{token}', [PublicVehicleController::class, 'showByQr'])->name('vehicles.qr');
    Route::get('/v1/vehicles/{qr_token}', [VehicleController::class, 'show'])->name('api.vehicles.show');
    Route::get('/v1/vehicles/{qr_token}/service-pack/{type}', [VehicleController::class, 'servicePack'])->name('api.vehicles.service-pack');
});

// IA Chat (Mistral)
Route::middleware('auth:web')->group(function () {
    Route::post('/chat', [\App\Http\Controllers\Api\AiChatController::class, 'chat']);
});
