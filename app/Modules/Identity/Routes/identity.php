<?php

use App\Modules\Identity\Http\Controllers\AiDocumentConsentController;
use App\Modules\Identity\Http\Controllers\DataExportController;
use App\Modules\Identity\Http\Controllers\GarageController;
use App\Modules\Identity\Http\Controllers\TwoFactorController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/profile/two-factor', [TwoFactorController::class, 'show'])->name('two-factor.show');
    Route::post('/profile/two-factor', [TwoFactorController::class, 'begin'])->name('two-factor.begin')->middleware('throttle:10,1');
    Route::post('/profile/two-factor/confirm', [TwoFactorController::class, 'confirm'])->name('two-factor.confirm')->middleware('throttle:10,1');
    Route::delete('/profile/two-factor', [TwoFactorController::class, 'destroy'])->name('two-factor.destroy')->middleware('throttle:10,1');
    Route::post('/profile/two-factor/cancel', [TwoFactorController::class, 'cancel'])->name('two-factor.cancel');
    Route::post('/ai-document-consent', [AiDocumentConsentController::class, 'store'])->name('ai-document-consent.store');
    Route::delete('/ai-document-consent', [AiDocumentConsentController::class, 'destroy'])->name('ai-document-consent.destroy');
    Route::get('/my-data', [DataExportController::class, 'index'])->name('data-export.index');
    Route::get('/data-export', [DataExportController::class, 'export'])->name('data-export.export');
    Route::get('/data-export/{file}', [DataExportController::class, 'download'])->name('data-export.download');
    Route::get('/garages', [GarageController::class, 'index'])->name('garages.index');
    Route::post('/garages', [GarageController::class, 'store'])->name('garages.store');
    Route::get('/garages/{garage}', [GarageController::class, 'show'])->name('garages.show');
    Route::put('/garages/{garage}', [GarageController::class, 'update'])->name('garages.update');
    Route::delete('/garages/{garage}', [GarageController::class, 'destroy'])->name('garages.destroy');
});
