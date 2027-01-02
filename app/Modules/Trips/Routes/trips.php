<?php

use App\Modules\Trips\Http\Controllers\MeetupController;
use App\Modules\Trips\Http\Controllers\TripRouteController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'verified'])->prefix('trips')->name('trips.')->group(function () {
    Route::prefix('routes')->name('routes.')->group(function () {
        Route::get('/', [TripRouteController::class, 'index'])->name('index');
        Route::get('/new', [TripRouteController::class, 'create'])->name('create');
        Route::post('/', [TripRouteController::class, 'store'])->name('store')->middleware(['throttle:10,1', 'not.suspended']);
        Route::get('/{route}', [TripRouteController::class, 'show'])->name('show')->withoutMiddleware(['auth', 'verified']);
        Route::get('/{route}/gpx', [TripRouteController::class, 'gpx'])->name('gpx')->withoutMiddleware(['auth', 'verified']);
        Route::post('/{route}/mark', [TripRouteController::class, 'mark'])->name('mark')->middleware('not.suspended');
        Route::get('/{route}/edit', [TripRouteController::class, 'edit'])->name('edit');
        Route::put('/{route}', [TripRouteController::class, 'update'])->name('update')->middleware('not.suspended');
        Route::delete('/{route}', [TripRouteController::class, 'destroy'])->name('destroy');
        Route::post('/{route}/photos', [TripRouteController::class, 'storePhotos'])->name('photos.store')->middleware(['throttle:10,1', 'not.suspended']);
    });

    Route::prefix('meetups')->name('meetups.')->group(function () {
        Route::get('/', [MeetupController::class, 'index'])->name('index');
        Route::get('/new', [MeetupController::class, 'create'])->name('create');
        Route::post('/', [MeetupController::class, 'store'])->name('store')->middleware(['throttle:10,1', 'not.suspended']);
        Route::get('/{meetup}', [MeetupController::class, 'show'])->name('show');
        Route::get('/{meetup}/edit', [MeetupController::class, 'edit'])->name('edit');
        Route::put('/{meetup}', [MeetupController::class, 'update'])->name('update')->middleware('not.suspended');
        Route::post('/{meetup}/cancel', [MeetupController::class, 'cancel'])->name('cancel')->middleware('not.suspended');
        Route::post('/{meetup}/attend', [MeetupController::class, 'attend'])->name('attend')->middleware('not.suspended');
        Route::delete('/{meetup}/attend', [MeetupController::class, 'leave'])->name('leave');
        Route::get('/{meetup}/calendar.ics', [MeetupController::class, 'ics'])->name('ics');
        Route::post('/{meetup}/photos', [MeetupController::class, 'storePhotos'])->name('photos.store')->middleware(['throttle:10,1', 'not.suspended']);
    });
});
