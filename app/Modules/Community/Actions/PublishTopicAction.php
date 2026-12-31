<?php

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Community\Services\ForumFollowService;
use App\Support\Analytics;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class PublishTopicAction
{
    public function __construct(private ForumFollowService $follows) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, mixed>  $photos
     */
    public function execute(User $user, array $data, array $photos = []): ForumTopic
    {
        $topic = DB::transaction(function () use ($user, $data, $photos) {
            $topic = ForumTopic::create([
                ...Arr::except($data, ['issue_id']),
                'vehicle_issue_id' => $data['issue_id'] ?? null,
                'user_id' => $user->id,
                'last_activity_at' => now(),
            ]);
            $topic->addPhotos($photos);
            $this->follows->ensureFollowing($topic, $user->id);

            return $topic;
        });

        Analytics::record(Analytics::TOPIC_PUBLISHED);

        return $topic;
    }
}
