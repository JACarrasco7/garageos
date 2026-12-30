<?php

namespace App\Modules\Community\Actions;

use App\Modules\Community\Models\ForumTopic;
use Illuminate\Support\Arr;

class UpdateTopicAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(ForumTopic $topic, array $data): void
    {
        $topic->update(Arr::except($data, ['issue_id']));
    }
}
