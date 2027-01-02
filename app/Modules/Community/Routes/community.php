<?php

use App\Modules\Community\Http\Controllers\ActivityController;
use App\Modules\Community\Http\Controllers\BlockController;
use App\Modules\Community\Http\Controllers\ClubController;
use App\Modules\Community\Http\Controllers\CommentController;
use App\Modules\Community\Http\Controllers\FollowController;
use App\Modules\Community\Http\Controllers\ForumPhotoController;
use App\Modules\Community\Http\Controllers\HelpfulVoteController;
use App\Modules\Community\Http\Controllers\MemberProfileController;
use App\Modules\Community\Http\Controllers\ModelPageController;
use App\Modules\Community\Http\Controllers\ModerationController;
use App\Modules\Community\Http\Controllers\ReplyController;
use App\Modules\Community\Http\Controllers\SearchController;
use App\Modules\Community\Http\Controllers\SolutionController;
use App\Modules\Community\Http\Controllers\SuspensionController;
use App\Modules\Community\Http\Controllers\TopicController;
use App\Modules\Community\Http\Controllers\UserFollowController;
use App\Modules\Community\Models\Comment;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'verified'])->name('club.')->group(function () {
    Route::get('/club', [ClubController::class, 'index'])->name('index');
    Route::get('/club/{car}', [ClubController::class, 'show'])->whereNumber('car')->name('show');
    Route::post('/club/{car}/like', [ClubController::class, 'like'])->name('like')->middleware(['throttle:60,1', 'not.suspended']);
    Route::get('/vehicles/{vehicle}/club', [ClubController::class, 'edit'])->name('edit');
    Route::put('/vehicles/{vehicle}/club', [ClubController::class, 'save'])->name('save')->middleware(['throttle:10,1', 'not.suspended']);
    Route::delete('/vehicles/{vehicle}/club', [ClubController::class, 'destroy'])->name('destroy');
});

// La actividad reciente de la comunidad: solo para quien tiene cuenta.
Route::middleware(['web', 'auth', 'verified'])->get('/comunidad', [ActivityController::class, 'index'])->name('community.activity');

// El buscador común de la comunidad, con freno al spam.
Route::middleware(['web', 'auth', 'verified'])->get('/comunidad/buscar', [SearchController::class, 'index'])
    ->middleware('throttle:community-search')
    ->name('community.search');

// La página de un modelo se lee sin sesión: es la puerta pública del foro y del club.
Route::middleware('web')->get('/modelos/{brand}/{model}', [ModelPageController::class, 'show'])->name('models.show');

// El perfil de aficionado: solo para quien tiene cuenta y el dueño puede ocultarlo.
Route::middleware(['web', 'auth', 'verified'])->get('/perfil/{user}', [MemberProfileController::class, 'show'])
    ->whereNumber('user')
    ->name('profile.show');

// Seguir a otro aficionado desde su perfil.
Route::middleware(['web', 'auth', 'verified'])->group(function () {
    Route::post('/perfil/{user}/seguir', [UserFollowController::class, 'store'])
        ->whereNumber('user')
        ->name('profile.follow')
        ->middleware('not.suspended');
    Route::delete('/perfil/{user}/seguir', [UserFollowController::class, 'destroy'])
        ->whereNumber('user')
        ->name('profile.unfollow');
});

// Bloquear y desbloquear a otro aficionado desde su perfil.
Route::middleware(['web', 'auth', 'verified'])->group(function () {
    Route::post('/perfil/{user}/bloquear', [BlockController::class, 'store'])
        ->whereNumber('user')
        ->name('profile.block');
    Route::delete('/perfil/{user}/bloquear', [BlockController::class, 'destroy'])
        ->whereNumber('user')
        ->name('profile.unblock');
});

Route::middleware(['web'])->prefix('community')->name('community.')->group(function () {
    // Leer el foro no pide cuenta, pero lleva freno al spam.
    Route::middleware('throttle:60,1')->group(function () {
        Route::get('/', [TopicController::class, 'index'])->name('index');
        Route::get('/fotos/{photo}', [ForumPhotoController::class, 'show'])->whereNumber('photo')->name('photos.show');
    });

    // Sugerencias mientras se escribe el título: público pero con su propio freno.
    Route::get('/similar', [TopicController::class, 'similar'])->middleware('throttle:forum-similar')->name('similar');

    // Escribir, seguir, marcar y denunciar: con cuenta.
    Route::middleware(['auth', 'verified'])->group(function () {
        Route::get('/new', [TopicController::class, 'create'])->name('create');
        Route::get('/reports', [ModerationController::class, 'index'])->name('reports.index');

        // Suspender cuentas: desde Denuncias y desde Administración, con buscador de usuarios.
        Route::get('/moderation/users', [SuspensionController::class, 'users'])->name('moderation.users');
        Route::post('/moderation/users/{user}/suspend', [SuspensionController::class, 'suspend'])
            ->whereNumber('user')->name('moderation.suspend');
        Route::delete('/moderation/users/{user}/suspend', [SuspensionController::class, 'lift'])
            ->whereNumber('user')->name('moderation.lift');

        // Freno al spam.
        Route::middleware('throttle:10,1')->group(function () {
            Route::post('/', [TopicController::class, 'store'])->name('store')->middleware('not.suspended');
            Route::post('/reports', [ModerationController::class, 'report'])->name('reports.store')->middleware('not.suspended');
            Route::post('/{topic:id}/replies', [ReplyController::class, 'store'])->whereNumber('topic')->name('replies.store')->middleware('not.suspended');
            Route::post('/comments/{type}/{id}', [CommentController::class, 'store'])
                ->whereIn('type', array_keys(Comment::TARGETS))
                ->whereNumber('id')
                ->name('comments.store')
                ->middleware('not.suspended');
        });

        Route::put('/replies/{reply}', [ReplyController::class, 'update'])->name('replies.update')->middleware('not.suspended');
        Route::delete('/replies/{reply}', [ReplyController::class, 'destroy'])->name('replies.destroy');
        Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
        Route::middleware('throttle:forum-helpful')->group(function () {
            Route::post('/replies/{reply}/helpful', [HelpfulVoteController::class, 'store'])->whereNumber('reply')->name('replies.helpful.store')->middleware('not.suspended');
            Route::delete('/replies/{reply}/helpful', [HelpfulVoteController::class, 'destroy'])->whereNumber('reply')->name('replies.helpful.destroy');
        });
        Route::delete('/photos/{photo}', [ReplyController::class, 'destroyPhoto'])->name('photos.destroy');
        Route::put('/moderation/{type}/{id}', [ModerationController::class, 'visibility'])
            ->whereIn('type', ['topic', 'reply', 'comment', 'photo', 'route', 'meetup', 'car', 'review', 'conversation'])->whereNumber('id')->name('visibility');

        Route::post('/{topic:id}/follow', [FollowController::class, 'store'])->whereNumber('topic')->name('follow')->middleware('not.suspended');
        Route::delete('/{topic:id}/follow', [FollowController::class, 'destroy'])->whereNumber('topic')->name('unfollow');
        Route::put('/{topic:id}/solution', [SolutionController::class, 'update'])->whereNumber('topic')->name('solution.update')->middleware('not.suspended');
        Route::delete('/{topic:id}/solution', [SolutionController::class, 'destroy'])->whereNumber('topic')->name('solution.destroy');
        Route::get('/{topic:id}/edit', [TopicController::class, 'edit'])->whereNumber('topic')->name('edit');
        Route::put('/{topic:id}', [TopicController::class, 'update'])->whereNumber('topic')->name('update')->middleware('not.suspended');
        Route::delete('/{topic:id}', [TopicController::class, 'destroy'])->whereNumber('topic')->name('destroy');
        Route::put('/{topic:id}/lock', [ModerationController::class, 'lock'])->whereNumber('topic')->name('lock');
        Route::get('/{topic}/entrar', [TopicController::class, 'enter'])->name('enter');
    });

    // Va al final para que /new y /reports no se tomen por la dirección de un tema.
    Route::middleware('throttle:60,1')->group(function () {
        Route::get('/{topic}', [TopicController::class, 'show'])->name('show');
    });
});
