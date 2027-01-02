<?php

namespace App\Modules\Community\Services;

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Community\Models\ForumTopicFollow;

class ForumReplyNotifier
{
    public function notifyFollowers(ForumTopic $topic, User $replier): void
    {
        if ($topic->hidden_at !== null) {
            return;
        }

        $blocked = $replier->blockedIds();

        $followers = ForumTopicFollow::query()
            ->where('topic_id', $topic->id)
            ->where('following', true)
            ->where('user_id', '!=', $replier->id)
            ->when($blocked !== [], fn ($query) => $query->whereNotIn('user_id', $blocked))
            ->pluck('user_id');

        foreach ($followers as $userId) {
            Notification::create([
                'user_id' => $userId,
                'type' => 'comunidad',
                'title' => "{$replier->shortName()} ha respondido a un tema que sigues",
                'body' => $topic->title,
                'channel' => 'in_app',
                'data' => ['url' => route('community.show', $topic, false)],
            ]);
        }
    }
}
