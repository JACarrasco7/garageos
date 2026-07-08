<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\WorkshopDashboardController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Cashier\Http\Controllers\WebhookController;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('/dashboard/glassmorphism', function () {
    return Inertia::render('DashboardGlassmorphism', [
        'vehicles' => [],
        'alerts' => [],
        'stats' => [
            'total_vehicles' => 0,
            'total_documents' => 0,
            'pending_alerts' => 0,
        ],
    ]);
})->middleware(['auth', 'verified'])->name('dashboard.glassmorphism');

Route::get('/dashboard/minimal', function () {
    return Inertia::render('DashboardMinimal', [
        'vehicles' => [],
        'alerts' => [],
        'stats' => [
            'total_vehicles' => 0,
            'total_documents' => 0,
            'pending_alerts' => 0,
        ],
    ]);
})->middleware(['auth', 'verified'])->name('dashboard.minimal');

Route::get('/dashboard/stats', [DashboardController::class, 'stats'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard.stats');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/fcm-token', [ProfileController::class, 'updateFcmToken'])->name('fcm-token.update');

    Route::get('/contact', [\App\Http\Controllers\ContactController::class, 'edit'])->name('contact.edit');
    Route::patch('/contact', [\App\Http\Controllers\ContactController::class, 'update'])->name('contact.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/subscription', [SubscriptionController::class, 'index'])->name('subscription.index');
    Route::get('/subscription/checkout/{plan}', [SubscriptionController::class, 'checkout'])->name('subscription.checkout');
    Route::get('/subscription/success', [SubscriptionController::class, 'success'])->name('subscription.success');
    Route::post('/subscription/cancel', [SubscriptionController::class, 'cancel'])->name('subscription.cancel');
    Route::post('/subscription/resume', [SubscriptionController::class, 'resume'])->name('subscription.resume');
    Route::get('/become-importer', function () {
        return Inertia::render('Subscription/Importer');
    })->name('subscription.importer');
});

Route::middleware(['auth', 'role:workshop'])->group(function () {
    Route::get('/workshop/dashboard', [WorkshopDashboardController::class, 'index'])->name('workshop.dashboard');
});

require __DIR__.'/auth.php';
require __DIR__.'/help.php';
require __DIR__.'/admin.php';
require __DIR__.'/../app/Modules/Providers/Routes/providers.php';
require base_path('app/Modules/Vehicle/Routes/vehicle.php');
require base_path('app/Modules/Maintenance/Routes/mobile_maintenance.php');
require base_path('app/Modules/Listings/Routes/web.php');
require __DIR__.'/mobile.php';
