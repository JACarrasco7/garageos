<?php

use App\Modules\Vehicle\Http\Controllers\PublicVehicleController;
use Illuminate\Support\Facades\Route;

// Public routes - No auth required
Route::middleware('throttle:share-token')->group(function () {
    Route::get('/public/vehicles/{token}', [PublicVehicleController::class, 'showByQr'])->name('public.vehicles.show');
    Route::get('/vehicles/qr/{token}', [PublicVehicleController::class, 'showByQr'])->name('vehicles.qr');
});

Route::middleware('throttle:share-files')->group(function () {
    Route::get('/public/vehicles/{token}/invoices/{entry}', [PublicVehicleController::class, 'invoice'])
        ->whereNumber('entry')
        ->name('public.vehicles.invoice');
    Route::get('/public/vehicles/{token}/photos/{photo}', [PublicVehicleController::class, 'jobPhoto'])
        ->whereNumber('photo')
        ->name('public.vehicles.job-photo');
    Route::get('/public/vehicles/{token}/car-photos/{photo}', [PublicVehicleController::class, 'carPhoto'])
        ->whereNumber('photo')
        ->name('public.vehicles.car-photo');
    Route::get('/public/vehicles/{token}/documents/{document}', [PublicVehicleController::class, 'document'])
        ->whereNumber('document')
        ->name('public.vehicles.document');
});
