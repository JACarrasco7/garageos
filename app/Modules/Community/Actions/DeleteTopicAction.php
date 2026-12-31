<?php

namespace App\Modules\Community\Actions;

use App\Modules\Community\Models\ForumTopic;

class DeleteTopicAction
{
    /**
     * Devuelve false si el tema ya tiene respuestas y no se puede borrar.
     */
    public function execute(ForumTopic $topic): bool
    {
        if ($topic->replies()->exists()) {
            return false;
        }

        $topic->delete();

        return true;
    }
}
