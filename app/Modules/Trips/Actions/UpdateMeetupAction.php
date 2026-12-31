<?php

namespace App\Modules\Trips\Actions;

use App\Modules\Trips\Models\Meetup;

class UpdateMeetupAction
{
    public function __construct(private NotifyMeetupAttendeesAction $notifier) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Meetup $meetup, array $data): void
    {
        $meetup->fill($data);
        $moved = $meetup->isDirty(['starts_at', 'place', 'city']);
        $meetup->save();

        if ($moved) {
            $this->notifier->execute($meetup, 'Cambia el sitio o la hora de una quedada');
        }
    }
}
