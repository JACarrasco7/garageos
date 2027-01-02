<?php

namespace App\Modules\Trips\Actions;

use App\Models\User;
use App\Modules\Community\Models\UserBlock;
use App\Modules\Trips\Models\Meetup;
use Illuminate\Support\Facades\DB;

class AttendMeetupAction
{
    /**
     * Apunta al usuario con su coche del club o lo deja en lista de espera si está llena.
     * Devuelve joined, updated, closed, waitlisted, already_waitlisted o blocked.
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

            if (UserBlock::existsBetween($user->id, $meetup->user_id)) {
                return 'blocked';
            }

            $alreadyGoing = $meetup->attendees()->where('users.id', $user->id)->exists();

            if ($alreadyGoing) {
                if (array_key_exists('club_car_id', $data)) {
                    $meetup->attendees()->updateExistingPivot($user->id, ['club_car_id' => $data['club_car_id']]);
                }

                return 'updated';
            }

            $full = $meetup->max_attendees && $meetup->attendees()->count() >= $meetup->max_attendees;
            $alreadyWaiting = $meetup->waitlist()->where('users.id', $user->id)->exists();

            if ($full) {
                if ($alreadyWaiting) {
                    if (array_key_exists('club_car_id', $data)) {
                        $meetup->waitlist()->updateExistingPivot($user->id, ['club_car_id' => $data['club_car_id']]);
                    }

                    return 'already_waitlisted';
                }

                $meetup->waitlist()->attach($user->id, ['club_car_id' => $data['club_car_id'] ?? null]);

                return 'waitlisted';
            }

            if ($alreadyWaiting) {
                $meetup->waitlist()->detach($user->id);
            }

            $meetup->attendees()->attach($user->id, ['club_car_id' => $data['club_car_id'] ?? null]);

            return 'joined';
        });
    }
}
