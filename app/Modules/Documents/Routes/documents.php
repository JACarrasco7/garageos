<?php

use App\Modules\Documents\Http\Controllers\CameraCaptureController;
use App\Modules\Documents\Http\Controllers\DocumentController;
use App\Modules\Documents\Http\Controllers\DocumentReaderController;
use App\Modules\Documents\Http\Controllers\VehicleDocumentReaderController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'verified'])->group(function () {
    Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::post('/documents/leer-coche', [VehicleDocumentReaderController::class, 'analyze'])->name('documents.car.analyze')->middleware('throttle:10,1');
    Route::get('/vehicles/{vehicle}/documents', [DocumentController::class, 'indexForVehicle'])->name('documents.vehicle.index');
    Route::get('/vehicles/{vehicle}/documents/upload', [DocumentController::class, 'create'])->name('documents.create');
    Route::get('/vehicles/{vehicle}/documents/leer', [DocumentReaderController::class, 'create'])->name('documents.read.create');
    Route::post('/vehicles/{vehicle}/documents/leer', [DocumentReaderController::class, 'analyze'])->name('documents.read.analyze')->middleware('throttle:10,1');
    Route::post('/vehicles/{vehicle}/documents/revisado', [DocumentReaderController::class, 'store'])->name('documents.read.store');
    Route::post('/vehicles/{vehicle}/documents', [DocumentController::class, 'store'])->name('documents.store')->middleware('throttle:uploads');
    Route::get('/documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
    Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');
    Route::get('/documents/{document}/file', [DocumentController::class, 'file'])->name('documents.file');

    Route::post('/camera/auth', [CameraCaptureController::class, 'generateAuth'])->name('camera.auth');
    Route::get('/camera/auth/{token}', [CameraCaptureController::class, 'validateAuth'])->name('camera.validate');
    Route::delete('/camera/auth/{token}', [CameraCaptureController::class, 'revokeAuth'])->name('camera.revoke');
});
