<?php

namespace App\Modules\Trips\Actions;

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Community\Models\UserBlock;
use App\Modules\Trips\Models\Meetup;
use Illuminate\Support\Facades\DB;

/**
 * Borrarse de una quedada. Si había lista de espera, entra el primero y se le avisa.
 */
class LeaveMeetupAction
{
    /**
     * @return array{promoted: User|null, left_waitlist: bool}
     */
    public function execute(User $user, Meetup $meetup): array
    {
        return DB::transaction(function () use ($user, $meetup) {
            $meetup = Meetup::visible()->lockForUpdate()->findOrFail($meetup->id);

            $waitlisted = $meetup->waitlist()->where('users.id', $user->id)->exists();

            if ($waitlisted) {
                $meetup->waitlist()->detach($user->id);
            }

            $wasGoing = $meetup->attendees()->where('users.id', $user->id)->exists();

            if (! $wasGoing) {
                return ['promoted' => null, 'left_waitlist' => $waitlisted];
            }

            $meetup->attendees()->detach($user->id);

            if ($meetup->cancelled_at !== null || $meetup->starts_at->isPast()) {
                return ['promoted' => null, 'left_waitlist' => false];
            }

            $promoted = $this->promoteFirstWaitlisted($meetup);

            return ['promoted' => $promoted, 'left_waitlist' => false];
        });
    }

    private function promoteFirstWaitlisted(Meetup $meetup): ?User
    {
        $count = $meetup->attendees()->count();

        if ($meetup->max_attendees !== null && $count >= $meetup->max_attendees) {
            return null;
        }

        $candidates = $meetup->waitlist()
            ->orderBy('meetup_waitlist.id')
            ->get()
            ->reject(fn (User $candidate) => UserBlock::existsBetween($meetup->user_id, $candidate->id));

        $next = $candidates->first();

        if ($next === null) {
            return null;
        }

        $meetup->waitlist()->detach($next->id);
        $meetup->attendees()->attach($next->id, ['club_car_id' => $next->pivot?->club_car_id]);

        Notification::create([
            'user_id' => $next->id,
            'type' => 'quedada',
            'title' => 'Se ha liberado una plaza en una quedada',
            'body' => $meetup->title,
            'channel' => 'in_app',
            'data' => ['url' => route('trips.meetups.show', $meetup, false)],
        ]);

        return $next;
    }
}
