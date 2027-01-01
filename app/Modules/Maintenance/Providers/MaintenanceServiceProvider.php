<?php

namespace App\Modules\Maintenance\Providers;

use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Maintenance\Policies\VehicleIssuePolicy;
use App\Modules\Maintenance\Services\AiDocumentReader;
use App\Modules\Maintenance\Services\DocumentReaderInterface;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class MaintenanceServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Migrations are in the root database/migrations directory
        $this->loadRoutesFrom(__DIR__.'/../Routes/maintenance.php');

        Gate::policy(VehicleIssue::class, VehicleIssuePolicy::class);
    }

    public function register(): void
    {
        $this->app->bind(DocumentReaderInterface::class, AiDocumentReader::class);
    }
}
