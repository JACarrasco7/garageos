<?php

namespace App\Modules\Community\Providers;

use App\Models\User;
use App\Modules\Community\Models\Comment;
use App\Modules\Community\Models\ForumTopic;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class CommunityServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/community.php');

        Gate::define('moderate-community', fn (User $user) => $user->isAdmin() || $user->isSuperAdmin());

        // Cada uno edita y borra lo suyo, mientras un moderador no lo haya ocultado.
        Gate::define('update-content', fn (User $user, Model $content) => $content->user_id === $user->id && $content->hidden_at === null);

        Gate::define('manage-solution', fn (User $user, ForumTopic $topic) => $topic->user_id === $user->id || $user->isAdmin() || $user->isSuperAdmin());

        Gate::define('delete-comment', fn (User $user, Comment $comment) => $comment->user_id === $user->id || $user->isAdmin() || $user->isSuperAdmin());

        RateLimiter::for('forum-similar', fn (Request $request) => Limit::perMinute(30)
            ->by('forum-similar:'.($request->user()?->id ?? $request->ip())));

        RateLimiter::for('forum-helpful', fn (Request $request) => Limit::perMinute(30)
            ->by('forum-helpful:'.($request->user()?->id ?? $request->ip())));

        RateLimiter::for('community-search', fn (Request $request) => Limit::perMinute(30)
            ->by('community-search:'.($request->user()?->id ?? $request->ip())));
    }
}
