<?php

namespace App\Modules\Community\Services;

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use Illuminate\Database\Eloquent\Model;

class CommentNotifier
{
    public function notifyOwner(Model $commentable, User $commenter): void
    {
        if ($commentable->hidden_at !== null || $commentable->user_id === null || $commentable->user_id === $commenter->id) {
            return;
        }

        $payload = match ($commentable::class) {
            TripRoute::class => [
                'title' => "{$commenter->shortName()} ha comentado en tu ruta",
                'body' => $commentable->title,
                'url' => route('trips.routes.show', $commentable, false),
            ],
            Meetup::class => [
                'title' => "{$commenter->shortName()} ha comentado en tu quedada",
                'body' => $commentable->title,
                'url' => route('trips.meetups.show', $commentable, false),
            ],
            ClubCar::class => [
                'title' => "{$commenter->shortName()} ha comentado en tu coche",
                'body' => $commentable->name(),
                'url' => route('club.show', $commentable, false),
            ],
            default => null,
        };

        if ($payload === null) {
            return;
        }

        Notification::create([
            'user_id' => $commentable->user_id,
            'type' => 'comentario',
            'title' => $payload['title'],
            'body' => $payload['body'],
            'channel' => 'in_app',
            'data' => ['url' => $payload['url']],
        ]);
    }
}
