<?php

namespace App\Modules\Vehicle\Providers;

use App\Modules\Alerts\Listeners\CreateDefaultAlertRules;
use App\Modules\Vehicle\Events\KmUpdated;
use App\Modules\Vehicle\Events\VehicleRegistered;
use App\Modules\Vehicle\Listeners\EvaluateMaintenanceAlerts;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Modules\Vehicle\Observers\VehicleKmObserver;
use App\Modules\Vehicle\Observers\VehiclePhotoObserver;
use App\Modules\Vehicle\Policies\VehiclePolicy;
use App\Modules\Vehicle\Services\ApiVehiculoLookup;
use App\Modules\Vehicle\Services\NullVehicleDataLookup;
use App\Modules\Vehicle\Services\VehicleDataLookup;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class VehicleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('share-token', function (Request $request) {
            $token = (string) $request->route('token');

            return Limit::perMinute(60)->by($request->ip().'|'.$token);
        });

        RateLimiter::for('share-files', function (Request $request) {
            return Limit::perMinute(600)->by($request->ip());
        });

        // Migrations are in the root database/migrations directory
        Route::group($this->routeConfiguration(), function () {
            $this->loadRoutesFrom(__DIR__.'/../Routes/vehicle.php');
        });

        // Public routes (no auth)
        Route::group($this->publicRouteConfiguration(), function () {
            $this->loadRoutesFrom(__DIR__.'/../Routes/public.php');
        });

        // Register Policy
        Gate::policy(Vehicle::class, VehiclePolicy::class);

        // Register Observer
        VehiclePhoto::observe(VehiclePhotoObserver::class);
        Vehicle::observe(VehicleKmObserver::class);

        // Listeners de eventos
        $this->app['events']->listen(
            VehicleRegistered::class,
            CreateDefaultAlertRules::class
        );

        $this->app['events']->listen(
            KmUpdated::class,
            EvaluateMaintenanceAlerts::class
        );
    }

    public function register(): void
    {
        $this->app->singleton(VehicleDataLookup::class, function ($app) {
            $driver = config('services.vehicle_lookup.driver');

            if (is_string($driver) && $driver !== '') {
                if (strtolower($driver) === 'null') {
                    return new NullVehicleDataLookup;
                }

                return class_exists($driver) && is_subclass_of($driver, VehicleDataLookup::class)
                    ? $app->make($driver)
                    : new NullVehicleDataLookup;
            }

            if (filled(config('services.vehicle_lookup.apivehiculo.api_key'))) {
                return $app->make(ApiVehiculoLookup::class);
            }

            return new NullVehicleDataLookup;
        });
    }

    protected function routeConfiguration(): array
    {
        return [
            'middleware' => ['web', 'auth', 'verified'],
        ];
    }

    protected function publicRouteConfiguration(): array
    {
        return [
            'middleware' => ['web'],
        ];
    }
}
