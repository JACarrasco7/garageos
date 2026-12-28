<?php

namespace App\Modules\Community\Services;

use App\Models\User;
use App\Modules\Community\Models\UserFollow;

class UserFollowService
{
    public function follow(User $follower, User $followed): void
    {
        UserFollow::firstOrCreate([
            'follower_id' => $follower->id,
            'followed_id' => $followed->id,
        ]);
    }

    public function unfollow(User $follower, User $followed): void
    {
        UserFollow::query()
            ->where('follower_id', $follower->id)
            ->where('followed_id', $followed->id)
            ->delete();
    }

    public function isFollowing(User $follower, User $followed): bool
    {
        return UserFollow::query()
            ->where('follower_id', $follower->id)
            ->where('followed_id', $followed->id)
            ->exists();
    }

    /** @return array<int, int> */
    public function followedIds(User $follower): array
    {
        return UserFollow::query()
            ->where('follower_id', $follower->id)
            ->pluck('followed_id')
            ->all();
    }
}
