<?php

namespace App\Modules\VehicleImport\Providers;

use App\Modules\VehicleImport\Http\Controllers\DocumentVerificationController;
use App\Modules\VehicleImport\Http\Controllers\ImportCalculationController;
use App\Modules\VehicleImport\Http\Controllers\ImportDocumentController;
use App\Modules\VehicleImport\Http\Controllers\ImportPaymentController;
use App\Modules\VehicleImport\Http\Controllers\PublicVehiclePortfolioController;
use App\Modules\VehicleImport\Http\Controllers\PublicVerificationController;
use App\Modules\VehicleImport\Http\Controllers\TransportEventController;
use App\Modules\VehicleImport\Http\Controllers\VehicleImportController;
use App\Modules\VehicleImport\Http\Controllers\VehicleImportOfferController;
use App\Modules\VehicleImport\Http\Controllers\VehicleImportRequestController;
use App\Modules\VehicleImport\Http\Controllers\VehicleVerificationController;
use App\Modules\VehicleImport\Http\Controllers\VinDecoderController;
use App\Modules\VehicleImport\Models\VehicleImport;
use App\Modules\VehicleImport\Policies\VehicleImportPolicy;
use App\Modules\VehicleImport\Services\ScrapeCircuitBreaker;
use App\Modules\VehicleImport\Services\ScrapeGuard;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class VehicleImportServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ScrapeCircuitBreaker::class, function () {
            return new ScrapeCircuitBreaker(
                failureThreshold: (int) config('scrape.circuit_breaker.failure_threshold', 3),
                cooldownSeconds: (int) config('scrape.circuit_breaker.cooldown_seconds', 1800),
                maxBackoffSeconds: (int) config('scrape.circuit_breaker.max_backoff_seconds', 7200),
            );
        });

        $this->app->singleton(ScrapeGuard::class, function () {
            return new ScrapeGuard(
                perMinute: (int) config('scrape.rate_limit.per_minute', 4),
                jitterMin: (float) config('scrape.rate_limit.jitter_min', 1.0),
                jitterMax: (float) config('scrape.rate_limit.jitter_max', 4.0),
                coolDownOnLimit: (int) config('scrape.rate_limit.cool_down_on_limit', 60),
                userAgents: (array) config('scrape.user_agents', []),
                acceptLanguages: (array) config('scrape.accept_languages', []),
                referers: (array) config('scrape.referers', []),
            );
        });
    }

    public function boot(): void
    {
        Gate::policy(
            VehicleImport::class,
            VehicleImportPolicy::class
        );

        Route::middleware(['web', 'auth'])->group(function () {
            // Rutas existentes del proceso de importación
            Route::get('/imports', [VehicleImportController::class, 'index'])->name('imports.index');
            Route::get('/imports/create', [VehicleImportController::class, 'create'])->name('imports.create');
            Route::post('/imports', [VehicleImportController::class, 'store'])->name('imports.store');
            Route::get('/imports/{import}', [VehicleImportController::class, 'show'])->name('imports.show');
            Route::get('/imports/{import}/wizard', [VehicleImportController::class, 'wizard'])->name('import.wizard');
            Route::post('/imports/{import}/upload', [VehicleImportController::class, 'uploadDocument'])->name('import.upload');
            Route::patch('/imports/{import}/step', [VehicleImportController::class, 'updateStep'])->name('import.update-step');
            Route::post('/imports/{import}/process', [VehicleImportController::class, 'process'])->name('imports.process');
            Route::delete('/imports/documents/{document}', [ImportDocumentController::class, 'destroy'])->name('import.documents.destroy');
            Route::get('/imports/{import}/valuation', [VehicleImportController::class, 'valuation'])->name('import.valuation');
            Route::post('/imports/{import}/certificate', [VehicleImportController::class, 'generateCertificate'])->name('import.certificate');
            Route::get('/imports/{import}/summary', [VehicleImportController::class, 'downloadSummary'])->name('import.summary');
            Route::post('/imports/{import}/confirm-delivery', [VehicleImportController::class, 'confirmDelivery'])->name('import.confirm-delivery');
            Route::get('/imports/{import}/providers', [VehicleImportController::class, 'suggestProviders'])->name('import.providers');

            // Verificación y Certificación GarageOS
            Route::get('/imports/{import}/verify', [VehicleVerificationController::class, 'index'])->name('import.verify');
            Route::patch('/imports/{import}/verify', [VehicleVerificationController::class, 'update'])->name('import.verify.update');
            Route::post('/imports/{import}/verify/report', [VehicleVerificationController::class, 'generateReport'])->name('import.verify.report');
            Route::post('/imports/{import}/verify/detailed', [VehicleVerificationController::class, 'generateDetailedReport'])->name('import.verify.detailed');

            // Hitos de pago para importaciones
            Route::post('/imports/{import}/payments/milestone', [ImportPaymentController::class, 'createMilestone'])->name('import.payments.milestone.create');
            Route::post('/imports/milestones/{milestone}/release', [ImportPaymentController::class, 'releaseMilestone'])->name('import.payments.milestone.release');

            // Eventos de tracking logístico
            Route::get('/imports/{import}/tracking', [TransportEventController::class, 'index'])->name('import.tracking.index');
            Route::post('/imports/{import}/tracking', [TransportEventController::class, 'store'])->name('import.tracking.store');

            // VIN Decoder API
            Route::post('/vin/decode', [VinDecoderController::class, 'decode'])->name('vin.decode');

            // Calculadora fiscal de importación
            Route::get('/imports/calculator', [ImportCalculationController::class, 'index'])->name('imports.calculator.index');
            Route::post('/imports/calculator/preview', [ImportCalculationController::class, 'preview'])->name('imports.calculator.preview');
            Route::post('/imports/calculator', [ImportCalculationController::class, 'store'])->name('imports.calculator.store');
            Route::get('/imports/calculator/{calculation}', [ImportCalculationController::class, 'show'])->name('imports.calculator.show');
            Route::delete('/imports/calculator/{calculation}', [ImportCalculationController::class, 'destroy'])->name('imports.calculator.destroy');

            // Scraping Mobile.de
            Route::post('/imports/scrape/mobile-de', [ImportCalculationController::class, 'scrapeMobileDe'])->name('imports.scrape.mobile-de');

            // Rutas para el sourcing (solicitudes y ofertas)
            Route::get('/vehicle-import/requests', [VehicleImportRequestController::class, 'index'])->name('vehicle-import.requests.index');
            Route::get('/vehicle-import/requests/create', [VehicleImportRequestController::class, 'create'])->name('vehicle-import.requests.create');
            Route::post('/vehicle-import/requests', [VehicleImportRequestController::class, 'store'])->name('vehicle-import.requests.store');
            Route::get('/vehicle-import/requests/{request}', [VehicleImportRequestController::class, 'show'])->name('vehicle-import.requests.show');

            Route::get('/vehicle-import/offers', [VehicleImportOfferController::class, 'index'])->name('vehicle-import.offers.index');
            Route::post('/vehicle-import/offers', [VehicleImportOfferController::class, 'store'])->name('vehicle-import.offers.store');
            Route::post('/vehicle-import/offers/{offer}/accept', [VehicleImportOfferController::class, 'accept'])->name('vehicle-import.offers.accept');

            // Verificación de documentos
            Route::post('/verify/id', [DocumentVerificationController::class, 'validateId'])->name('verify.id');
            Route::post('/verify/document', [DocumentVerificationController::class, 'verifyDocument'])->name('verify.document');
            Route::post('/verify/contract', [DocumentVerificationController::class, 'verifyContract'])->name('verify.contract');
        });

        // Rutas públicas
        Route::get('/vehicle-import/portfolio/{user}', [PublicVehiclePortfolioController::class, 'show'])->name('vehicle-import.portfolio.show');
        Route::get('/verify/{certificateId}', [PublicVerificationController::class, 'show'])->name('verification.show');
    }
}
