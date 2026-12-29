<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class CloseUserSessionsAction
{
    public function closeOthers(User $user, string $currentSessionId): void
    {
        $this->deleteSessions($user->id, $currentSessionId);
    }

    public function closeAll(User $user): void
    {
        $this->deleteSessions($user->id);
    }

    private function deleteSessions(int $userId, ?string $exceptSessionId = null): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        DB::table(config('session.table', 'sessions'))
            ->where('user_id', $userId)
            ->when($exceptSessionId !== null, fn ($query) => $query->where('id', '!=', $exceptSessionId))
            ->delete();
    }
}
