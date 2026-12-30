<?php

namespace App\Modules\Maintenance\Providers;

use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Maintenance\Policies\VehicleIssuePolicy;
use App\Modules\Maintenance\Services\AiDocumentReader;
use App\Modules\Maintenance\Services\DeepSeekInvoiceReader;
use App\Modules\Maintenance\Services\DocumentReaderInterface;
use App\Modules\Maintenance\Services\InvoiceReaderInterface;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class MaintenanceServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Migrations are in the root database/migrations directory
        $this->loadRoutesFrom(__DIR__.'/../Routes/maintenance.php');

        Gate::policy(VehicleIssue::class, VehicleIssuePolicy::class);

        RateLimiter::for('invoice-reader', function (Request $request) {
            return Limit::perDay(max(1, (int) config('services.deepseek.daily_limit', 20)))
                ->by('invoice-reader:'.($request->user()?->id ?? $request->ip()))
                ->response(fn (Request $request, array $headers) => response()->json([
                    'message' => 'Has llegado al límite de lecturas de facturas de hoy. Prueba mañana o rellena los datos a mano.',
                ], 429, $headers));
        });
    }

    public function register(): void
    {
        $this->app->bind(DocumentReaderInterface::class, AiDocumentReader::class);
        $this->app->bind(InvoiceReaderInterface::class, DeepSeekInvoiceReader::class);
    }
}
