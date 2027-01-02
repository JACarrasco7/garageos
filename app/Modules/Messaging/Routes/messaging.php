<?php

use App\Modules\Messaging\Http\Controllers\MessagingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'verified'])->group(function () {
    Route::prefix('messaging')->name('messaging.')->group(function () {
        Route::get('/', [MessagingController::class, 'index'])->name('index');
        Route::post('/', [MessagingController::class, 'store'])->name('store')->middleware(['throttle:20,1', 'not.suspended']);
        Route::post('/new/{user}', [MessagingController::class, 'start'])
            ->whereNumber('user')
            ->name('start')
            ->middleware(['throttle:20,1', 'not.suspended']);

        Route::prefix('{conversation}')->group(function () {
            Route::get('/', [MessagingController::class, 'show'])->name('show');
            Route::post('/reply', [MessagingController::class, 'reply'])->name('reply')->middleware(['throttle:60,1', 'not.suspended']);
            Route::post('/read', [MessagingController::class, 'markAsRead'])->name('read');
            Route::post('/archive', [MessagingController::class, 'archive'])->name('archive');
            Route::post('/report', [MessagingController::class, 'report'])->name('report')->middleware(['throttle:10,1', 'not.suspended']);
            Route::post('/block', [MessagingController::class, 'block'])->name('block');
        });
    });
});
