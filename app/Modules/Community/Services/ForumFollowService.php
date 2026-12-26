<?php

namespace App\Modules\Community\Services;

use App\Modules\Community\Models\ForumTopic;
use App\Modules\Community\Models\ForumTopicFollow;

class ForumFollowService
{
    public function follow(ForumTopic $topic, int $userId): void
    {
        ForumTopicFollow::updateOrCreate(
            ['topic_id' => $topic->id, 'user_id' => $userId],
            ['following' => true],
        );
    }

    public function unfollow(ForumTopic $topic, int $userId): void
    {
        ForumTopicFollow::updateOrCreate(
            ['topic_id' => $topic->id, 'user_id' => $userId],
            ['following' => false],
        );
    }

    /**
     * Alta automatica al escribir. Si ya dejo de seguirlo, se respeta.
     */
    public function ensureFollowing(ForumTopic $topic, int $userId): void
    {
        ForumTopicFollow::firstOrCreate(
            ['topic_id' => $topic->id, 'user_id' => $userId],
            ['following' => true],
        );
    }

    public function isFollowing(ForumTopic $topic, int $userId): bool
    {
        return $topic->follows()
            ->where('user_id', $userId)
            ->where('following', true)
            ->exists();
    }
}
