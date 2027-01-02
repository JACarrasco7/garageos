<?php

use App\Http\Controllers\Api\AiChatController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\UnsubscribeEmailController;
use App\Modules\Alerts\Http\Controllers\PushController;
use App\Modules\Identity\Http\Controllers\DataExportController;
use App\Modules\Maintenance\Services\DocumentReaderInterface;
use App\Services\AiChatService;
use App\Support\Analytics;
use App\Support\HomeContent;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    Analytics::record(Analytics::HOME_VISIT);

    return Inertia::render('Welcome', [
        'meta' => [
            'title' => 'El historial de tu coche, con facturas',
            'description' => 'Apunta el mantenimiento, recibe avisos de ITV y seguro y enseña el historial con un enlace cuando lo vendas.',
            'canonical' => url('/'),
            'type' => 'website',
            'jsonld' => [HomeContent::websiteSchema(), HomeContent::faqSchema()],
        ],
        ...HomeContent::toProps(),
    ]);
})->name('home');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', RobotsController::class)->name('robots');

Route::get('/privacidad', fn () => Inertia::render('Legal/Privacy', [
    'meta' => [
        'title' => 'Privacidad',
        'description' => 'Qué datos guarda GarageOS, para qué se usan, con quién se comparten y cómo se borran.',
        'canonical' => route('privacy'),
    ],
    'controller' => config('app.controller'),
    'documentReader' => app(DocumentReaderInterface::class)->available(),
    'googleReviews' => filled(config('services.google_places.api_key')),
    'assistant' => app(AiChatService::class)->available(),
    'vehicleLookup' => filled(config('services.vehicle_lookup.apivehiculo.api_key')),
    'sentry' => filled(config('sentry.dsn')),
]))->name('privacy');
Route::redirect('/privacy', '/privacidad');

// Baja de un tipo de correo desde el enlace firmado que va en cada aviso, sin necesidad de entrar.
// El GET solo enseña la confirmación: los antivirus de correo abren los enlaces y no deben dar de baja a nadie.
Route::middleware(['signed', 'throttle:30,1'])->group(function () {
    Route::get('/correo/baja/{user}/{type}', [UnsubscribeEmailController::class, 'show'])->name('email.unsubscribe');
    Route::post('/correo/baja/{user}/{type}/confirmar', [UnsubscribeEmailController::class, 'confirm'])->name('email.unsubscribe.confirm');
});
Route::get('/condiciones', fn () => Inertia::render('Legal/Terms', [
    'meta' => [
        'title' => 'Condiciones de uso',
        'description' => 'Normas de uso de GarageOS para particulares y talleres.',
        'canonical' => route('terms'),
    ],
    'controller' => config('app.controller'),
]))->name('terms');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Borrar la cuenta también debe poder hacerse sin el correo verificado.
Route::middleware('auth')->delete('/account', [DataExportController::class, 'deleteAccount'])->name('account.delete');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/visibility', [ProfileController::class, 'updateVisibility'])->name('profile.visibility');
    Route::patch('/profile/messages', [ProfileController::class, 'updateMessagePolicy'])->name('profile.messages');
    Route::patch('/profile/alerts', [ProfileController::class, 'updateAlertPreferences'])->name('profile.alerts');
    Route::patch('/profile/emails', [ProfileController::class, 'updateEmailPreferences'])->name('profile.emails');
    Route::post('/push/subscribe', [PushController::class, 'store'])->name('push.subscribe');
    Route::delete('/push/subscribe', [PushController::class, 'destroy'])->name('push.unsubscribe');
    Route::post('/push/test', [PushController::class, 'test'])->name('push.test')->middleware('throttle:5,1');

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
