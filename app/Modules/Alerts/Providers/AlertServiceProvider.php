<?php

namespace App\Modules\Alerts\Providers;

use App\Modules\Alerts\Events\AlertTriggered;
use App\Modules\Alerts\Listeners\SendNotification;
use App\Modules\Alerts\Listeners\UpdateOilAlert;
use App\Modules\Maintenance\Listeners\SyncMaintenancePlanAlerts;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AlertServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Cargar rutas
        Route::group(['middleware' => ['web', 'auth', 'verified']], function () {
            $this->loadRoutesFrom(__DIR__.'/../Routes/alerts.php');
        });

        // Registrar listeners de alertas
        $this->app['events']->listen(
            AlertTriggered::class,
            SendNotification::class
        );

        MaintenanceEntry::saved(fn (MaintenanceEntry $entry) => app(UpdateOilAlert::class)->handle($entry));
        MaintenanceEntry::deleted(fn (MaintenanceEntry $entry) => app(UpdateOilAlert::class)->handle($entry));

        MaintenanceEntry::saved(fn (MaintenanceEntry $entry) => app(SyncMaintenancePlanAlerts::class)->saved($entry));
        MaintenanceEntry::deleted(fn (MaintenanceEntry $entry) => app(SyncMaintenancePlanAlerts::class)->deleted($entry));
    }

    public function register(): void
    {
        //
    }
}
