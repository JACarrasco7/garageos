<?php

namespace App\Modules\Alerts\Providers;

use App\Modules\Alerts\Events\AlertTriggered;
use App\Modules\Alerts\Jobs\SendPushJob;
use App\Modules\Alerts\Listeners\SendNotification;
use App\Modules\Alerts\Listeners\UpdateOilAlert;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Alerts\Models\PushSubscription;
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

        // Todo aviso que se ve en la app sale también al móvil si el usuario tiene algún dispositivo apuntado.
        Notification::created(function (Notification $notification) {
            if ($notification->channel === 'in_app' && $notification->user_id !== null
                && PushSubscription::where('user_id', $notification->user_id)->exists()) {
                SendPushJob::dispatch($notification)->afterCommit();
            }
        });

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
