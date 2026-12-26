<?php

use App\Modules\Community\Http\Controllers\ClubController;
use App\Modules\Community\Http\Controllers\FollowController;
use App\Modules\Community\Http\Controllers\ModerationController;
use App\Modules\Community\Http\Controllers\ReplyController;
use App\Modules\Community\Http\Controllers\SolutionController;
use App\Modules\Community\Http\Controllers\TopicController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->name('club.')->group(function () {
    Route::get('/club', [ClubController::class, 'index'])->name('index');
    Route::get('/club/{car}', [ClubController::class, 'show'])->whereNumber('car')->name('show');
    Route::post('/club/{car}/like', [ClubController::class, 'like'])->name('like')->middleware('throttle:60,1');
    Route::get('/vehicles/{vehicle}/club', [ClubController::class, 'edit'])->name('edit');
    Route::put('/vehicles/{vehicle}/club', [ClubController::class, 'save'])->name('save')->middleware('throttle:10,1');
    Route::delete('/vehicles/{vehicle}/club', [ClubController::class, 'destroy'])->name('destroy');
});

Route::middleware(['web', 'auth'])->prefix('community')->name('community.')->group(function () {
    Route::get('/', [TopicController::class, 'index'])->name('index');
    Route::get('/new', [TopicController::class, 'create'])->name('create');
    Route::get('/reports', [ModerationController::class, 'index'])->name('reports.index');

    // Freno al spam.
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/', [TopicController::class, 'store'])->name('store');
        Route::post('/reports', [ModerationController::class, 'report'])->name('reports.store');
        Route::post('/{topic}/replies', [ReplyController::class, 'store'])->name('replies.store');
    });

    Route::put('/replies/{reply}', [ReplyController::class, 'update'])->name('replies.update');
    Route::delete('/replies/{reply}', [ReplyController::class, 'destroy'])->name('replies.destroy');
    Route::delete('/photos/{photo}', [ReplyController::class, 'destroyPhoto'])->name('photos.destroy');
    Route::put('/moderation/{type}/{id}', [ModerationController::class, 'visibility'])
        ->whereIn('type', ['topic', 'reply', 'route', 'meetup', 'car'])->whereNumber('id')->name('visibility');

    Route::get('/{topic}', [TopicController::class, 'show'])->name('show');
    Route::post('/{topic}/follow', [FollowController::class, 'store'])->whereNumber('topic')->name('follow');
    Route::delete('/{topic}/follow', [FollowController::class, 'destroy'])->whereNumber('topic')->name('unfollow');
    Route::put('/{topic}/solution', [SolutionController::class, 'update'])->whereNumber('topic')->name('solution.update');
    Route::delete('/{topic}/solution', [SolutionController::class, 'destroy'])->whereNumber('topic')->name('solution.destroy');
    Route::get('/{topic}/edit', [TopicController::class, 'edit'])->name('edit');
    Route::put('/{topic}', [TopicController::class, 'update'])->name('update');
    Route::delete('/{topic}', [TopicController::class, 'destroy'])->name('destroy');
    Route::put('/{topic}/lock', [ModerationController::class, 'lock'])->name('lock');
});
