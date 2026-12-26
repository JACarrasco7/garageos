<?php

use App\Modules\Vehicle\Http\Controllers\PublicVehicleController;
use Illuminate\Support\Facades\Route;

// Public routes - No auth required
Route::get('/public/vehicles/{token}', [PublicVehicleController::class, 'showByQr'])->name('public.vehicles.show');
Route::get('/public/vehicles/{token}/invoices/{entry}', [PublicVehicleController::class, 'invoice'])
    ->whereNumber('entry')
    ->middleware('throttle:30,1')
    ->name('public.vehicles.invoice');
Route::get('/vehicles/qr/{token}', [PublicVehicleController::class, 'showByQr'])->name('vehicles.qr');
Route::get('/public/vehicles/{token}/photos/{photo}', [PublicVehicleController::class, 'jobPhoto'])
    ->whereNumber('photo')
    ->name('public.vehicles.job-photo');
