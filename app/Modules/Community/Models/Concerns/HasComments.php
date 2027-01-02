<?php

namespace App\Modules\Community\Models\Concerns;

use App\Models\User;
use App\Modules\Community\Models\Comment;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Lo que se puede comentar: rutas, quedadas y coches del club.
 */
trait HasComments
{
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    /** No se comenta lo de alguien con quien hay bloqueo, ni donde ya comentó esa persona. */
    public function hasBlockedCommenter(User $user): bool
    {
        $related = $user->blockedIds();

        if ($related === []) {
            return false;
        }

        if (in_array($this->user_id, $related, true)) {
            return true;
        }

        return Comment::query()
            ->where('commentable_type', $this->getMorphClass())
            ->where('commentable_id', $this->getKey())
            ->whereIn('user_id', $related)
            ->exists();
    }

    protected static function bootHasComments(): void
    {
        static::deleting(function (self $content): void {
            $content->comments()->get()->each->delete();
        });
    }
}
