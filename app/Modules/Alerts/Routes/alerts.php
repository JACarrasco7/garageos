<?php

use App\Modules\Alerts\Http\Controllers\AlertsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/alerts', [AlertsController::class, 'index'])->name('alerts.index');
    Route::get('/alerts/calendar', [AlertsController::class, 'calendar'])->name('alerts.calendar');
    Route::post('/alerts/read', [AlertsController::class, 'markAllRead'])->name('alerts.read-all');
    Route::post('/alerts/{notification}/read', [AlertsController::class, 'markRead'])->name('alerts.read');
    Route::post('/vehicles/{vehicle}/alert-rules', [AlertsController::class, 'store'])->name('alert-rules.store');
    Route::post('/alert-rules/{rule}/complete', [AlertsController::class, 'complete'])->name('alert-rules.complete');
    Route::delete('/alert-rules/{rule}', [AlertsController::class, 'destroy'])->name('alert-rules.destroy');
    Route::put('/alert-rules/{rule}', [AlertsController::class, 'update'])->name('alert-rules.update');
});
