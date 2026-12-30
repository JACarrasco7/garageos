<?php

namespace App\Modules\Trips\Actions;

use App\Modules\Trips\Models\Meetup;

class CancelMeetupAction
{
    public function __construct(private NotifyMeetupAttendeesAction $notifier) {}

    public function execute(Meetup $meetup): void
    {
        if ($meetup->cancelled_at) {
            return;
        }

        $meetup->update(['cancelled_at' => now()]);
        $this->notifier->execute($meetup, 'Quedada cancelada');
    }
}
