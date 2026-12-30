<?php

namespace App\Modules\Trips\Actions;

use App\Models\User;
use App\Modules\Community\Services\UserFollowNotifier;
use App\Modules\Trips\Models\Meetup;

class PublishMeetupAction
{
    public function __construct(private UserFollowNotifier $followNotifier) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, array $data): Meetup
    {
        $meetup = Meetup::create([...$data, 'user_id' => $user->id]);
        $meetup->attendees()->attach($user->id);
        $this->followNotifier->notifyMeetup($meetup);

        return $meetup;
    }
}
