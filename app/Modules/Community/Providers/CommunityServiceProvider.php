<?php

namespace App\Modules\Community\Providers;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class CommunityServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/community.php');

        Gate::define('moderate-community', fn (User $user) => $user->isAdmin() || $user->isSuperAdmin());

        // Cada uno edita y borra lo suyo, mientras un moderador no lo haya ocultado.
        Gate::define('update-content', fn (User $user, Model $content) => $content->user_id === $user->id && $content->hidden_at === null);
    }
}
