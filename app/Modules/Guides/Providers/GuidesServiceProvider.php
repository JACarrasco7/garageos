<?php

namespace App\Modules\Guides\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class GuidesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/guides.php');

        Gate::define('manage-guides', fn (User $user) => $user->isAdmin() || $user->isSuperAdmin());
    }
}
