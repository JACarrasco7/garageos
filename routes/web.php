<?php

use App\Http\Controllers\Api\AiChatController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SubscriptionController;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Guides\Models\Guide;
use App\Modules\Identity\Http\Controllers\DataExportController;
use App\Modules\Maintenance\Services\DocumentReaderInterface;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'meta' => [
            'title' => 'GarageOS: el historial de tu coche, con facturas',
            'description' => 'Apunta el mantenimiento, recibe avisos de ITV y seguro y enseña el historial con un enlace cuando lo vendas.',
        ],
    ]);
});

Route::get('/sitemap.xml', function () {
    $urls = Guide::published()->latest('updated_at')->get()
        ->map(fn (Guide $guide) => ['loc' => route('guides.show', $guide->slug), 'lastmod' => $guide->updated_at->toDateString()])
        ->prepend(['loc' => route('guides.index')])
        ->prepend(['loc' => url('/')])
        ->concat(
            ForumTopic::visible()->latest('last_activity_at')->get(['id', 'slug', 'last_activity_at'])
                ->map(fn (ForumTopic $topic) => ['loc' => route('community.show', $topic), 'lastmod' => $topic->last_activity_at->toDateString()])
                ->prepend(['loc' => route('community.index')])
        );

    return response()->view('sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml');
});

Route::get('/privacidad', fn () => Inertia::render('Legal/Privacy', [
    'controller' => config('app.controller'),
    'invoiceReader' => filled(config('services.deepseek.api_key')),
    'documentReader' => app(DocumentReaderInterface::class)->available(),
    'googleReviews' => filled(config('services.google_places.api_key')),
    'assistant' => filled(config('services.mistral.api_key')),
    'vehicleLookup' => filled(config('services.vehicle_lookup.apivehiculo.api_key')),
    'sentry' => filled(config('sentry.dsn')),
]))->name('privacy');
Route::redirect('/privacy', '/privacidad');
Route::get('/condiciones', fn () => Inertia::render('Legal/Terms', ['controller' => config('app.controller')]))->name('terms');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Borrar la cuenta también debe poder hacerse sin el correo verificado.
Route::middleware('auth')->delete('/account', [DataExportController::class, 'deleteAccount'])->name('account.delete');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/visibility', [ProfileController::class, 'updateVisibility'])->name('profile.visibility');
    Route::patch('/profile/alerts', [ProfileController::class, 'updateAlertPreferences'])->name('profile.alerts');
    Route::post('/fcm-token', [ProfileController::class, 'updateFcmToken'])->name('fcm-token.update');

    // En web y no en api: el asistente usa la sesión del usuario.
    Route::post('/assistant', [AiChatController::class, 'chat'])->name('assistant.chat')->middleware('throttle:assistant');

    Route::get('/contact', [ContactController::class, 'edit'])->name('contact.edit');
    Route::patch('/contact', [ContactController::class, 'update'])->name('contact.update')->middleware('throttle:contact');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/subscription', [SubscriptionController::class, 'index'])->name('subscription.index');
    Route::get('/subscription/checkout/{plan}', [SubscriptionController::class, 'checkout'])->name('subscription.checkout');
    Route::get('/subscription/success', [SubscriptionController::class, 'success'])->name('subscription.success');
    Route::post('/subscription/cancel', [SubscriptionController::class, 'cancel'])->name('subscription.cancel');
    Route::post('/subscription/resume', [SubscriptionController::class, 'resume'])->name('subscription.resume');
    Route::redirect('/become-importer', '/subscription');
});

require __DIR__.'/auth.php';
require __DIR__.'/help.php';
require __DIR__.'/admin.php';
require __DIR__.'/../app/Modules/Providers/Routes/providers.php';
require base_path('app/Modules/Listings/Routes/web.php');
// La antigua versión móvil (/m): los enlaces y accesos guardados van a la única que queda.
Route::get('/m/{path?}', fn (?string $path = null) => redirect(
    preg_match('#^(dashboard|alerts|vehicles(/\d+)?)$#', (string) $path) ? "/{$path}" : '/dashboard'
))->where('path', '.*');
