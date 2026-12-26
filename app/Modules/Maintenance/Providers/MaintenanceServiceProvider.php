<?php

namespace App\Modules\Maintenance\Providers;

use Illuminate\Support\ServiceProvider;

class MaintenanceServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Migrations are in the root database/migrations directory
        $this->loadRoutesFrom(__DIR__.'/../Routes/maintenance.php');
    }

    public function register(): void
    {
        //
    }
}
