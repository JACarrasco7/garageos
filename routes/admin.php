<?php

use App\Modules\Admin\Http\Controllers\AdminController;
use App\Modules\Maintenance\Http\Controllers\WorkshopClaimController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'verified', 'role:superadmin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/stripe-keys', [AdminController::class, 'stripeKeys'])->name('stripe-keys');
    Route::put('/stripe-keys', [AdminController::class, 'updateStripeKeys'])->name('stripe-keys.update');
    Route::put('/workshop-claims/{claim}/approve', [WorkshopClaimController::class, 'approve'])->whereNumber('claim')->name('claims.approve');
    Route::put('/workshop-claims/{claim}/reject', [WorkshopClaimController::class, 'reject'])->whereNumber('claim')->name('claims.reject');
});
