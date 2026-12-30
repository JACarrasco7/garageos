<?php

namespace App\Modules\Trips\Actions;

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Trips\Models\Meetup;

class NotifyMeetupAttendeesAction
{
    public function execute(Meetup $meetup, string $title): void
    {
        $meetup->attendees()->where('users.id', '!=', $meetup->user_id)->get()->each(fn (User $user) => Notification::create([
            'user_id' => $user->id,
            'type' => 'quedada',
            'title' => $title,
            'body' => $meetup->title,
            'channel' => 'in_app',
            'data' => ['url' => route('trips.meetups.show', $meetup, false)],
        ]));
    }
}
