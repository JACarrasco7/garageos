<?php

namespace App\Modules\Community\Services;

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Community\Models\UserFollow;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;

/**
 * Avisos dentro de la app a quien sigue a un autor cuando publica una ruta o una quedada.
 */
class UserFollowNotifier
{
    public function notifyRoute(TripRoute $route): void
    {
        if ($route->hidden_at !== null) {
            return;
        }

        $author = $route->author;
        if ($author === null || $author->profile_hidden) {
            return;
        }

        $this->notifyFollowers(
            $author,
            "{$author->shortName()} ha publicado una ruta nueva",
            $route->title,
            route('trips.routes.show', $route, false),
        );
    }

    public function notifyMeetup(Meetup $meetup): void
    {
        if ($meetup->hidden_at !== null || $meetup->cancelled_at !== null) {
            return;
        }

        $author = $meetup->author;
        if ($author === null || $author->profile_hidden) {
            return;
        }

        $this->notifyFollowers(
            $author,
            "{$author->shortName()} ha publicado una quedada nueva",
            $meetup->title,
            route('trips.meetups.show', $meetup, false),
        );
    }

    private function notifyFollowers(User $author, string $title, string $body, string $url): void
    {
        $followers = UserFollow::query()
            ->where('followed_id', $author->id)
            ->pluck('follower_id');

        foreach ($followers as $userId) {
            Notification::create([
                'user_id' => $userId,
                'type' => 'comunidad',
                'title' => $title,
                'body' => $body,
                'channel' => 'in_app',
                'data' => ['url' => $url],
            ]);
        }
    }
}
