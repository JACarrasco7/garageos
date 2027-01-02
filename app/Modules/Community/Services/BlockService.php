<?php

namespace App\Modules\Community\Services;

use App\Models\User;
use App\Modules\Community\Models\UserBlock;
use App\Modules\Community\Models\UserFollow;
use App\Modules\Messaging\Models\Conversation;
use Illuminate\Support\Facades\DB;

/**
 * Bloquear a otro aficionado: ninguno puede escribir, comentar lo del otro,
 * seguir ni apuntarse a sus quedadas, y no se enseñan mutuamente.
 */
class BlockService
{
    public function block(User $blocker, User $blocked): void
    {
        if ($blocker->is($blocked)) {
            abort(403);
        }

        DB::transaction(function () use ($blocker, $blocked) {
            UserBlock::firstOrCreate([
                'blocker_id' => $blocker->id,
                'blocked_id' => $blocked->id,
            ]);

            UserFollow::query()
                ->where(function ($query) use ($blocker, $blocked) {
                    $query->where('follower_id', $blocker->id)->where('followed_id', $blocked->id)
                        ->orWhere('follower_id', $blocked->id)->where('followed_id', $blocker->id);
                })
                ->delete();

            Conversation::query()
                ->where(function ($query) use ($blocker, $blocked) {
                    $query->where('buyer_id', $blocker->id)->where('seller_id', $blocked->id)
                        ->orWhere('buyer_id', $blocked->id)->where('seller_id', $blocker->id);
                })
                ->update(['status' => 'blocked']);
        });
    }

    public function unblock(User $blocker, User $blocked): void
    {
        UserBlock::query()
            ->where('blocker_id', $blocker->id)
            ->where('blocked_id', $blocked->id)
            ->delete();

        if (UserBlock::existsBetween($blocker->id, $blocked->id)) {
            return;
        }

        Conversation::query()
            ->where(function ($query) use ($blocker, $blocked) {
                $query->where('buyer_id', $blocker->id)->where('seller_id', $blocked->id)
                    ->orWhere('buyer_id', $blocked->id)->where('seller_id', $blocker->id);
            })
            ->where('status', 'blocked')
            ->update(['status' => 'active']);
    }
}
