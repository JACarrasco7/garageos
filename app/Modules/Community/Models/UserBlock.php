<?php

namespace App\Modules\Community\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserBlock extends Model
{
    protected $table = 'user_blocks';

    protected $fillable = ['blocker_id', 'blocked_id'];

    public function blocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocker_id');
    }

    public function blocked(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_id');
    }

    /** Hay bloqueo entre los dos, en cualquier dirección. */
    public static function existsBetween(int $a, int $b): bool
    {
        return static::query()
            ->where(function (Builder $query) use ($a, $b) {
                $query->where(fn (Builder $q) => $q->where('blocker_id', $a)->where('blocked_id', $b))
                    ->orWhere(fn (Builder $q) => $q->where('blocker_id', $b)->where('blocked_id', $a));
            })
            ->exists();
    }

    /** @return array<int, int> */
    public static function relatedIds(int $userId): array
    {
        return static::query()
            ->where('blocker_id', $userId)
            ->orWhere('blocked_id', $userId)
            ->get(['blocker_id', 'blocked_id'])
            ->map(fn (UserBlock $block) => $block->blocker_id === $userId ? $block->blocked_id : $block->blocker_id)
            ->unique()
            ->values()
            ->all();
    }
}
