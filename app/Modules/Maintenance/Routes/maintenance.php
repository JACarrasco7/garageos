<?php

use App\Http\Middleware\PreventDuplicateSubmission;
use App\Modules\Maintenance\Http\Controllers\ItvController;
use App\Modules\Maintenance\Http\Controllers\MaintenanceController;
use App\Modules\Maintenance\Http\Controllers\MaintenancePlanController;
use App\Modules\Maintenance\Http\Controllers\PublicWorkshopController;
use App\Modules\Maintenance\Http\Controllers\QuoteController;
use App\Modules\Maintenance\Http\Controllers\VehicleIssueController;
use App\Modules\Maintenance\Http\Controllers\WorkshopClaimController;
use App\Modules\Maintenance\Http\Controllers\WorkshopController;
use App\Modules\Maintenance\Http\Controllers\WorkshopQuickAccessController;
use Illuminate\Support\Facades\Route;

// User workshop management (auth required)
Route::middleware(['web', 'auth', 'verified'])->group(function () {
    Route::get('/maintenance', [MaintenanceController::class, 'index'])->name('maintenance.index');
    Route::get('/vehicles/{vehicle}/maintenance', [MaintenanceController::class, 'indexForVehicle'])->name('maintenance.vehicle.index');
    Route::get('/vehicles/{vehicle}/maintenance/create', [MaintenanceController::class, 'create'])->name('maintenance.create');
    Route::post('/vehicles/{vehicle}/maintenance', [MaintenanceController::class, 'store'])->name('maintenance.store')->middleware(['throttle:uploads', PreventDuplicateSubmission::class]);
    Route::post('/vehicles/{vehicle}/itv', [ItvController::class, 'store'])->name('itv.store')->middleware('throttle:uploads');
    Route::put('/vehicles/{vehicle}/itv/settings', [ItvController::class, 'updateSettings'])->name('itv.settings');

    Route::get('/vehicles/{vehicle}/maintenance/bulk', [MaintenanceController::class, 'bulk'])->name('maintenance.bulk');
    Route::post('/vehicles/{vehicle}/maintenance/bulk', [MaintenanceController::class, 'storeBulk'])->name('maintenance.bulk.store');
    Route::get('/maintenance/{entry}/edit', [MaintenanceController::class, 'edit'])->name('maintenance.edit');
    Route::put('/maintenance/{entry}', [MaintenanceController::class, 'update'])->name('maintenance.update');
    Route::delete('/maintenance/{entry}', [MaintenanceController::class, 'destroy'])->name('maintenance.destroy');
    Route::get('/maintenance/{entry}/invoice', [MaintenanceController::class, 'invoice'])->name('maintenance.invoice');

    Route::get('/maintenance/photos/{photo}', [MaintenanceController::class, 'photo'])->name('maintenance.photo');

    // Plan de mantenimiento del coche
    Route::post('/vehicles/{vehicle}/maintenance-plan', [MaintenancePlanController::class, 'store'])->name('maintenance-plan.store');
    Route::post('/vehicles/{vehicle}/maintenance-plan/propose', [MaintenancePlanController::class, 'propose'])->name('maintenance-plan.propose');
    Route::put('/vehicles/{vehicle}/maintenance-plan/{interval}', [MaintenancePlanController::class, 'update'])->name('maintenance-plan.update');
    Route::post('/vehicles/{vehicle}/maintenance-plan/{interval}/confirm', [MaintenancePlanController::class, 'confirm'])->name('maintenance-plan.confirm');
    Route::delete('/vehicles/{vehicle}/maintenance-plan/{interval}', [MaintenancePlanController::class, 'destroy'])->name('maintenance-plan.destroy');

    // Averías abiertas del coche
    Route::post('/vehicles/{vehicle}/issues', [VehicleIssueController::class, 'store'])->name('issues.store');
    Route::put('/issues/{issue}/close', [VehicleIssueController::class, 'close'])->name('issues.close');
    Route::put('/issues/{issue}/reopen', [VehicleIssueController::class, 'reopen'])->name('issues.reopen');
    Route::delete('/issues/{issue}', [VehicleIssueController::class, 'destroy'])->name('issues.destroy');
    Route::get('/issues/{issue}/photo', [VehicleIssueController::class, 'photo'])->name('issues.photo');

    // El taller propio y los trabajos que sus clientes le atribuyen
    Route::get('/my-workshop', [WorkshopController::class, 'mine'])->name('workshops.mine');
    Route::post('/my-workshop', [WorkshopController::class, 'save'])->name('workshops.save')->middleware('not.suspended');
    Route::put('/my-workshop/jobs/{entry}', [WorkshopController::class, 'confirm'])->name('workshops.confirm')->middleware('not.suspended');

    Route::get('/workshops/search', [PublicWorkshopController::class, 'search'])->name('workshops.search')->middleware('throttle:60,1');
    Route::post('/workshops/{workshop}/review', [PublicWorkshopController::class, 'review'])->name('workshops.review')->middleware(['throttle:10,1', 'not.suspended']);
    Route::post('/workshops/{workshop}/claim', [WorkshopClaimController::class, 'store'])->name('workshops.claim')->middleware(['throttle:10,1', 'not.suspended']);
    Route::put('/workshops/{workshop}/profile', [WorkshopController::class, 'updateProfile'])->name('workshops.profile')->middleware('not.suspended');
    Route::put('/workshops/{workshop}/reviews/{review}/reply', [WorkshopController::class, 'reply'])->name('workshops.reviews.reply')->middleware('not.suspended');
    Route::delete('/workshops/{workshop}/reviews/{review}/reply', [WorkshopController::class, 'deleteReply'])->name('workshops.reviews.reply.destroy');
    Route::put('/workshops/{workshop}/verify', [WorkshopController::class, 'verify'])->name('workshops.verify')->middleware('role:superadmin');

    // Presupuestos: el cliente pide, el taller responde y el cliente decide
    Route::get('/quotes', [QuoteController::class, 'index'])->name('quotes.index');
    Route::get('/quotes/create', [QuoteController::class, 'create'])->name('quotes.create');
    Route::post('/quotes', [QuoteController::class, 'store'])->name('quotes.store')->middleware(['throttle:quotes', 'not.suspended']);
    Route::put('/quotes/{quote}/respond', [QuoteController::class, 'respond'])->name('quotes.respond')->middleware('not.suspended');
    Route::put('/quotes/{quote}/decline', [QuoteController::class, 'decline'])->name('quotes.decline')->middleware('not.suspended');
    Route::put('/quotes/{quote}/cancel', [QuoteController::class, 'cancel'])->name('quotes.cancel')->middleware('not.suspended');
    Route::put('/quotes/{quote}/accept', [QuoteController::class, 'accept'])->name('quotes.accept')->middleware('not.suspended');
    Route::put('/quotes/{quote}/reject', [QuoteController::class, 'reject'])->name('quotes.reject')->middleware('not.suspended');
});

// Directorio público
// Acceso rápido del taller desde el correo: enlace firmado y con caducidad, sin cuenta.
Route::middleware(['web', 'signed', 'throttle:30,1'])->group(function () {
    Route::get('/taller/acceso/{workshop}', [WorkshopQuickAccessController::class, 'show'])->name('workshops.quick.show');
    Route::post('/taller/acceso/{workshop}/trabajos/{entry}', [WorkshopQuickAccessController::class, 'confirm'])->name('workshops.quick.confirm')->middleware('not.suspended');
});

Route::middleware('web')->group(function () {
    Route::get('/workshops', [PublicWorkshopController::class, 'index'])->name('workshops.public');
    Route::get('/workshops/{workshop}/google-reviews', [PublicWorkshopController::class, 'googleReviews'])
        ->whereNumber('workshop')
        ->middleware('throttle:10,1')
        ->name('workshops.google-reviews');
    Route::get('/workshops/{workshop}', [PublicWorkshopController::class, 'show'])->whereNumber('workshop')->name('workshops.public.show');
});
