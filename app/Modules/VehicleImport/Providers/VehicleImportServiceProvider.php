<?php

namespace App\Modules\VehicleImport\Providers;

use App\Modules\VehicleImport\Http\Controllers\ImportCalculationController;
use App\Modules\VehicleImport\Http\Controllers\ImportDocumentController;
use App\Modules\VehicleImport\Http\Controllers\ImportPaymentController;
use App\Modules\VehicleImport\Http\Controllers\PublicVehiclePortfolioController;
use App\Modules\VehicleImport\Http\Controllers\TransportEventController;
use App\Modules\VehicleImport\Http\Controllers\VehicleImportController;
use App\Modules\VehicleImport\Http\Controllers\VehicleImportOfferController;
use App\Modules\VehicleImport\Http\Controllers\VehicleImportRequestController;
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

        Route::middleware(['web', 'auth', 'verified'])->group(function () {
            // La calculadora va antes de /imports/{import}, que si no se la come.
            Route::get('/imports/calculator', [ImportCalculationController::class, 'index'])->name('imports.calculator.index');
            Route::post('/imports/calculator/preview', [ImportCalculationController::class, 'preview'])->name('imports.calculator.preview');
            Route::post('/imports/calculator', [ImportCalculationController::class, 'store'])->name('imports.calculator.store');
            Route::delete('/imports/calculator/{calculation}', [ImportCalculationController::class, 'destroy'])->name('imports.calculator.destroy');

            Route::get('/imports', [VehicleImportController::class, 'index'])->name('imports.index');
            Route::post('/imports', [VehicleImportController::class, 'store'])->name('imports.store');
            Route::get('/imports/{import}', [VehicleImportController::class, 'show'])->name('imports.show')->whereNumber('import');
            Route::put('/imports/{import}', [VehicleImportController::class, 'update'])->name('imports.update');
            Route::delete('/imports/{import}', [VehicleImportController::class, 'destroy'])->name('imports.destroy')->whereNumber('import');
            Route::post('/imports/{import}/steps/{step}', [VehicleImportController::class, 'toggleStep'])->name('imports.steps.toggle');
            Route::post('/imports/{import}/temporary-plate', [VehicleImportController::class, 'temporaryPlate'])->name('imports.temporary-plate');
            Route::post('/imports/{import}/finish', [VehicleImportController::class, 'finish'])->name('imports.finish')->middleware('vehicle.limit');
            Route::post('/imports/{import}/confirm-delivery', [VehicleImportController::class, 'confirmDelivery'])->name('import.confirm-delivery');

            Route::post('/imports/{import}/documents', [ImportDocumentController::class, 'store'])->name('import.documents.store');
            Route::get('/imports/documents/{document}', [ImportDocumentController::class, 'show'])->name('import.documents.show');
            Route::delete('/imports/documents/{document}', [ImportDocumentController::class, 'destroy'])->name('import.documents.destroy');

            // Hitos de pago para importaciones
            Route::post('/imports/{import}/payments/milestone', [ImportPaymentController::class, 'createMilestone'])->name('import.payments.milestone.create');
            Route::post('/imports/milestones/{milestone}/release', [ImportPaymentController::class, 'releaseMilestone'])->name('import.payments.milestone.release');

            // Eventos de tracking logístico
            Route::get('/imports/{import}/tracking', [TransportEventController::class, 'index'])->name('import.tracking.index');
            Route::post('/imports/{import}/tracking', [TransportEventController::class, 'store'])->name('import.tracking.store');

            // VIN Decoder API
            Route::post('/vin/decode', [VinDecoderController::class, 'decode'])->name('vin.decode');

            // Rutas para el sourcing (solicitudes y ofertas)
            Route::get('/vehicle-import/requests', [VehicleImportRequestController::class, 'index'])->name('vehicle-import.requests.index');
            Route::get('/vehicle-import/requests/create', [VehicleImportRequestController::class, 'create'])->name('vehicle-import.requests.create');
            Route::post('/vehicle-import/requests', [VehicleImportRequestController::class, 'store'])->name('vehicle-import.requests.store');
            Route::get('/vehicle-import/requests/{request}', [VehicleImportRequestController::class, 'show'])->name('vehicle-import.requests.show');

            Route::get('/vehicle-import/offers', [VehicleImportOfferController::class, 'index'])->name('vehicle-import.offers.index');
            Route::post('/vehicle-import/offers', [VehicleImportOfferController::class, 'store'])->name('vehicle-import.offers.store');
            Route::post('/vehicle-import/offers/{offer}/accept', [VehicleImportOfferController::class, 'accept'])->name('vehicle-import.offers.accept');
        });

        // Rutas públicas
        Route::middleware('web')->group(function () {
            Route::get('/vehicle-import/portfolio/{user}', [PublicVehiclePortfolioController::class, 'show'])->name('vehicle-import.portfolio.show');
        });
    }
}
