<?php

namespace App\Providers;

use App\Support\BackupAudit;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\PermissionServiceProvider;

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

        TrustProxies::at((string) config('app.trusted_proxies', '*'));

        $this->configureRateLimits();

        if ($this->app->environment('production')) {
            if (str_starts_with((string) config('app.url'), 'https://')) {
                URL::forceScheme('https');
            }

            $warnings = BackupAudit::warnings(
                (array) config('backup.backup.destination.disks', []),
                config('backup.backup.password'),
            );

            foreach ($warnings as $warning) {
                Log::warning($warning);
            }
        }
    }

    private function configureRateLimits(): void
    {
        $byUserOrIp = fn (Request $request) => (string) ($request->user()?->id ?? $request->ip());

        RateLimiter::for('register', fn (Request $request) => Limit::perMinute((int) config('limits.register.per_minute'))->by($request->ip()));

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
