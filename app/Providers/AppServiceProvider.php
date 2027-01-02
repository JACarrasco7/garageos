<?php

namespace App\Providers;

use App\Support\BackupAudit;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use RuntimeException;
use Spatie\Permission\PermissionServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->register(PermissionServiceProvider::class);
    }

    public function boot(): void
    {
        // En local y en los tests, cualquier consulta perezosa salta como error para no dejar N+1.
        Model::preventLazyLoading($this->app->environment('local', 'testing'));

        Vite::prefetch(concurrency: 3);

        TrustProxies::at((string) config('app.trusted_proxies', '127.0.0.1,::1'));

        $this->configureRateLimits();

        Event::listen(DiagnosingHealth::class, fn () => $this->checkHealth());

        if ($this->app->environment('production')) {
            if (str_starts_with((string) config('app.url'), 'https://')) {
                URL::forceScheme('https');
            }

            $this->logBackupWarningsOnceADay(BackupAudit::warnings(
                (array) config('backup.backup.destination.disks', []),
                config('backup.backup.password'),
            ));
        }
    }

    /**
     * @param  array<int, string>  $warnings
     */
    private function logBackupWarningsOnceADay(array $warnings): void
    {
        $today = now()->toDateString();

        foreach ($warnings as $warning) {
            try {
                if (! Cache::add('backup-audit:'.$today.':'.md5($warning), true, now()->endOfDay())) {
                    continue;
                }
            } catch (Throwable) {
                // Sin caché (instalación nueva, sin tablas) se avisa igual en vez de romper el arranque.
            }

            Log::warning($warning);
        }
    }

    /**
     * Lo que comprueba /up: la base responde, la caché guarda datos y el disco deja escribir.
     */
    private function checkHealth(): void
    {
        DB::select('select 1');

        Cache::put('health:latido', 'ok', 5);

        if (Cache::get('health:latido') !== 'ok') {
            throw new RuntimeException('La caché no guarda datos.');
        }

        if (! is_writable(storage_path('app'))) {
            throw new RuntimeException('No se puede escribir en storage/app.');
        }
    }

    private function configureRateLimits(): void
    {
        $byUserOrIp = fn (Request $request) => (string) ($request->user()?->id ?? $request->ip());

        RateLimiter::for('register', fn (Request $request) => Limit::perMinute((int) config('limits.register.per_minute'))->by($request->ip()));

        RateLimiter::for('public-vehicle', fn (Request $request) => Limit::perMinute((int) config('limits.public_vehicle.per_minute'))->by($request->ip()));

        RateLimiter::for('vehicle-api', fn (Request $request) => Limit::perMinute((int) config('limits.vehicle_api.per_minute'))->by($request->ip()));

        RateLimiter::for('vehicle-catalog', fn (Request $request) => Limit::perMinute((int) config('limits.vehicle_catalog.per_minute'))->by($byUserOrIp($request)));

        foreach (['contact', 'quotes', 'reports', 'comments', 'messages'] as $name) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute((int) config("limits.{$name}.per_minute"))->by($byUserOrIp($request)));
        }

        RateLimiter::for('uploads', fn (Request $request) => [
            Limit::perMinute((int) config('limits.uploads.per_minute'))->by($byUserOrIp($request)),
            Limit::perDay((int) config('limits.uploads.per_day'))->by($byUserOrIp($request)),
        ]);

        RateLimiter::for('assistant', fn (Request $request) => [
            Limit::perMinute((int) config('limits.assistant.per_minute'))->by($byUserOrIp($request)),
            Limit::perDay((int) config('limits.assistant.daily_per_user'))->by('assistant:user:'.$byUserOrIp($request)),
            Limit::perDay((int) config('limits.assistant.daily_global'))->by('assistant:global'),
        ]);
    }
}
