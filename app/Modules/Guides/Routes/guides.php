<?php

use App\Modules\Guides\Http\Controllers\GuideController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->prefix('guias')->name('guides.')->group(function () {
    Route::middleware(['auth', 'verified', 'can:manage-guides'])->group(function () {
        Route::get('/nueva', [GuideController::class, 'create'])->name('create');
        Route::post('/', [GuideController::class, 'store'])->name('store');
        Route::get('/{guide}/editar', [GuideController::class, 'edit'])->whereNumber('guide')->name('edit');
        Route::put('/{guide}', [GuideController::class, 'update'])->whereNumber('guide')->name('update');
        Route::delete('/{guide}', [GuideController::class, 'destroy'])->whereNumber('guide')->name('destroy');
    });

    Route::get('/', [GuideController::class, 'index'])->name('index');
    Route::get('/{slug}', [GuideController::class, 'show'])->name('show');
});
