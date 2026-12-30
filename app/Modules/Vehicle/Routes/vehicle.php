<?php

use App\Modules\Vehicle\Http\Controllers\KmController;
use App\Modules\Vehicle\Http\Controllers\SharedVehicleController;
use App\Modules\Vehicle\Http\Controllers\VehicleController;
use App\Modules\Vehicle\Http\Controllers\VehicleImportController;
use App\Modules\Vehicle\Http\Controllers\VehicleInviteController;
use App\Modules\Vehicle\Http\Controllers\VehicleLookupController;
use App\Modules\Vehicle\Http\Controllers\VehicleMemberController;
use App\Modules\Vehicle\Http\Controllers\VehiclePartsController;
use App\Modules\Vehicle\Http\Controllers\VehiclePhotoController;
use App\Modules\Vehicle\Http\Controllers\VehicleShareLinkController;
use App\Modules\Vehicle\Http\Controllers\VehicleSpecsController;
use App\Modules\Vehicle\Http\Controllers\VehicleTransferController;
use Illuminate\Support\Facades\Route;

Route::get('/vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
Route::get('/vehicles/import', [VehicleImportController::class, 'create'])->name('vehicles.import.create');
Route::post('/vehicles/import', [VehicleImportController::class, 'store'])->name('vehicles.import.store')->middleware('throttle:uploads');
Route::get('/vehicles/export', [VehicleImportController::class, 'export'])->name('vehicles.export');
Route::get('/vehicles/create', [VehicleController::class, 'create'])->name('vehicles.create');
Route::post('/vehicles/lookup', VehicleLookupController::class)->name('vehicles.lookup')->middleware('throttle:10,1');
// La dirección antigua del alta por pasos.
Route::redirect('/vehicles/wizard', '/vehicles/create');
Route::post('/vehicles', [VehicleController::class, 'store'])->name('vehicles.store')->middleware('vehicle.limit');
Route::get('/vehicles/{vehicle}', [VehicleController::class, 'show'])->name('vehicles.show');
Route::get('/vehicles/{vehicle}/photos', [VehiclePhotoController::class, 'index'])->name('vehicles.photos.index');
Route::post('/vehicles/{vehicle}/photos', [VehiclePhotoController::class, 'store'])->name('vehicles.photos.store')->middleware('throttle:uploads');
Route::put('/vehicles/{vehicle}/photos/{photo}', [VehiclePhotoController::class, 'update'])->name('vehicles.photos.update');
Route::post('/vehicles/{vehicle}/photos/reorder', [VehiclePhotoController::class, 'reorder'])->name('vehicles.photos.reorder');
Route::delete('/vehicles/{vehicle}/photos/{photo}', [VehiclePhotoController::class, 'destroy'])->name('vehicles.photos.destroy');
Route::get('/vehicles/{vehicle}/photos/{photo}/file', [VehiclePhotoController::class, 'file'])->name('vehicles.photos.file');
Route::get('/vehicles/{vehicle}/photos/{photo}/thumb', [VehiclePhotoController::class, 'thumb'])->name('vehicles.photos.thumb');
Route::post('/vehicles/{vehicle}/photo', [VehiclePhotoController::class, 'store'])->name('vehicles.photo.store')->middleware('throttle:uploads');
Route::delete('/vehicles/{vehicle}/photo', [VehiclePhotoController::class, 'destroy'])->name('vehicles.photo.destroy');
Route::get('/vehicles/{vehicle}/edit', [VehicleController::class, 'edit'])->name('vehicles.edit');
Route::put('/vehicles/{vehicle}', [VehicleController::class, 'update'])->name('vehicles.update');
Route::delete('/vehicles/{vehicle}', [VehicleController::class, 'destroy'])->name('vehicles.destroy');
Route::put('/vehicles/{vehicle}/parts', [VehiclePartsController::class, 'update'])->name('vehicles.parts.update');
Route::put('/vehicles/{vehicle}/specs', [VehicleSpecsController::class, 'update'])->name('vehicles.specs.update');
Route::put('/vehicles/{vehicle}/share', [VehicleController::class, 'updateShare'])->name('vehicles.share.update');
Route::post('/vehicles/{vehicle}/share/regenerate', [VehicleController::class, 'regenerateShareLink'])->name('vehicles.share.regenerate');
Route::get('/vehicles/{vehicle}/share/qr', [VehicleController::class, 'shareQr'])->name('vehicles.share.qr');
Route::put('/vehicles/{vehicle}/activate', [VehicleController::class, 'activate'])->name('vehicles.activate');
Route::post('/vehicles/{vehicle}/km', [KmController::class, 'store'])->name('vehicles.km.store');
Route::delete('/km/{reading}', [KmController::class, 'destroy'])->name('vehicles.km.destroy');
Route::post('/vehicles/{vehicle}/transfer', [VehicleTransferController::class, 'store'])->name('vehicles.transfer.store');
Route::delete('/vehicles/{vehicle}/transfer', [VehicleTransferController::class, 'destroy'])->name('vehicles.transfer.destroy');
Route::get('/transfers/{token}', [VehicleTransferController::class, 'show'])->name('transfers.show')->withoutMiddleware('verified');
Route::post('/transfers/{token}', [VehicleTransferController::class, 'accept'])->name('transfers.accept')->withoutMiddleware('verified')->middleware('throttle:10,1');
Route::get('/vehicles/{vehicle}/report', [VehicleController::class, 'generateReport'])->name('vehicles.report');

// Coche compartido con alguien de casa: rutas propias del dueño y del invitado.
Route::post('/vehicles/{vehicle}/members', [VehicleMemberController::class, 'store'])->name('vehicles.members.store')->middleware('throttle:10,1');
Route::put('/vehicles/{vehicle}/members/{member}', [VehicleMemberController::class, 'update'])->name('vehicles.members.update');
Route::delete('/vehicles/{vehicle}/members/{member}', [VehicleMemberController::class, 'destroy'])->name('vehicles.members.destroy');
Route::post('/vehicles/{vehicle}/share-links', [VehicleShareLinkController::class, 'store'])->name('vehicles.share-links.store')->middleware('throttle:10,1');
Route::delete('/vehicles/{vehicle}/share-links/{link}', [VehicleShareLinkController::class, 'destroy'])->name('vehicles.share-links.destroy');
Route::get('/invitations/{token}', [VehicleInviteController::class, 'show'])->name('shared.invites.show')->middleware('throttle:share-token');
Route::post('/invitations/{token}', [VehicleInviteController::class, 'accept'])->name('shared.invites.accept')->middleware('throttle:10,1');
Route::get('/shared/{vehicle}', [SharedVehicleController::class, 'show'])->name('shared.vehicles.show');
Route::post('/shared/{vehicle}/km', [SharedVehicleController::class, 'storeKm'])->name('shared.vehicles.km.store');
Route::post('/shared/{vehicle}/maintenance', [SharedVehicleController::class, 'storeMaintenance'])->name('shared.vehicles.maintenance.store');
Route::post('/shared/{vehicle}/issues', [SharedVehicleController::class, 'storeIssue'])->name('shared.vehicles.issues.store');
Route::delete('/shared/{vehicle}/leave', [SharedVehicleController::class, 'leave'])->name('shared.vehicles.leave');
Route::get('/shared/{vehicle}/invoices/{entry}', [SharedVehicleController::class, 'invoice'])->whereNumber('entry')->name('shared.vehicles.invoice')->middleware('throttle:share-files');
Route::get('/shared/{vehicle}/documents/{document}', [SharedVehicleController::class, 'document'])->whereNumber('document')->name('shared.vehicles.document')->middleware('throttle:share-files');
Route::get('/shared/{vehicle}/photos/{photo}', [SharedVehicleController::class, 'photo'])->whereNumber('photo')->name('shared.vehicles.photo')->middleware('throttle:share-files');
Route::get('/shared/{vehicle}/job-photos/{photo}', [SharedVehicleController::class, 'jobPhoto'])->whereNumber('photo')->name('shared.vehicles.job-photo')->middleware('throttle:share-files');
