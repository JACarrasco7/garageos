<?php

use App\Modules\Alerts\Http\Controllers\AlertsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/alerts', [AlertsController::class, 'index'])->name('alerts.index');
    Route::post('/alerts/read', [AlertsController::class, 'markAllRead'])->name('alerts.read-all');
    Route::post('/alerts/{notification}/read', [AlertsController::class, 'markRead'])->name('alerts.read');
    Route::put('/alert-rules/{rule}', [AlertsController::class, 'update'])->name('alert-rules.update');
});
