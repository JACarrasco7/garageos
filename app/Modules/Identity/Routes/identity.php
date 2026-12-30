<?php

use App\Modules\Identity\Http\Controllers\AiDocumentConsentController;
use App\Modules\Identity\Http\Controllers\AiInvoiceConsentController;
use App\Modules\Identity\Http\Controllers\DataExportController;
use App\Modules\Identity\Http\Controllers\GarageController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/ai-invoice-consent', [AiInvoiceConsentController::class, 'store'])->name('ai-invoice-consent.store');
    Route::delete('/ai-invoice-consent', [AiInvoiceConsentController::class, 'destroy'])->name('ai-invoice-consent.destroy');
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
