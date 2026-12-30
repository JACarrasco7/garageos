<?php

namespace App\Modules\Trips\Actions;

use App\Models\User;
use App\Modules\Trips\Models\Meetup;
use Illuminate\Support\Facades\DB;

class AttendMeetupAction
{
    /**
     * Apunta al usuario con su coche del club, con bloqueo para no pasar el aforo.
     * Devuelve joined, updated, closed o full.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, Meetup $meetup, array $data): string
    {
        return DB::transaction(function () use ($user, $meetup, $data) {
            $meetup = Meetup::visible()->lockForUpdate()->findOrFail($meetup->id);

            if ($meetup->cancelled_at || $meetup->starts_at->isPast()) {
                return 'closed';
            }

            $alreadyGoing = $meetup->attendees()->where('users.id', $user->id)->exists();

            if ($alreadyGoing) {
                if (array_key_exists('club_car_id', $data)) {
                    $meetup->attendees()->updateExistingPivot($user->id, ['club_car_id' => $data['club_car_id']]);
                }

                return 'updated';
            }

            $full = $meetup->max_attendees && $meetup->attendees()->count() >= $meetup->max_attendees;

            if ($full) {
                return 'full';
            }

            $meetup->attendees()->attach($user->id, ['club_car_id' => $data['club_car_id'] ?? null]);

            return 'joined';
        });
    }
}
