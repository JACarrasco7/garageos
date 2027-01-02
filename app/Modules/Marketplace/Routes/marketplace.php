<?php

use App\Modules\Marketplace\Http\Controllers\ListingAnalysisController;
use App\Modules\Marketplace\Http\Controllers\MarketplaceController;
use App\Modules\Marketplace\Models\SaleReport;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'verified'])->prefix('marketplace')->name('marketplace.')->group(function () {
    Route::get('/', [MarketplaceController::class, 'index'])->name('index');
    Route::get('/my-listings', [MarketplaceController::class, 'myListings'])->name('my-listings');

    Route::middleware('subscription:marketplace.create')->group(function () {
        Route::get('/create', [MarketplaceController::class, 'create'])->name('create');
        Route::post('/', [MarketplaceController::class, 'store'])->name('store-listing')->middleware('not.suspended');
    });

    Route::get('/analyze', [ListingAnalysisController::class, 'create'])->name('analyze.create');
    Route::post('/analyze', [ListingAnalysisController::class, 'store'])->name('analyze.store');

    Route::prefix('listings/{listing}')->group(function () {
        Route::get('/', [MarketplaceController::class, 'show'])->name('show-listing');
        Route::get('/edit', [MarketplaceController::class, 'edit'])->name('edit');
        Route::patch('/', [MarketplaceController::class, 'update'])->name('update')->middleware('not.suspended');
        Route::delete('/', [MarketplaceController::class, 'destroy'])->name('destroy');
        Route::post('/favorite', [MarketplaceController::class, 'toggleFavorite'])->name('favorite');
        Route::post('/payment', [MarketplaceController::class, 'createPayment'])->name('payment');
        Route::get('/checkout', [MarketplaceController::class, 'checkout'])->name('checkout');
    });
});

// Los informes de venta antiguos ahora son el enlace del historial, que solo enseña lo que el dueño comparte.
Route::get('/r/{token}', function (string $token) {
    $report = SaleReport::where('token', $token)->where('is_active', true)->with('vehicle')->firstOrFail();
    abort_if($report->isExpired(), 404);

    return redirect()->route('public.vehicles.show', $report->vehicle->qr_token);
})->middleware('web')->name('marketplace.public');
