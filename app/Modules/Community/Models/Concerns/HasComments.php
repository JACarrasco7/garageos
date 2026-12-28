<?php

namespace App\Modules\Community\Models\Concerns;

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

    protected static function bootHasComments(): void
    {
        static::deleting(function (self $content): void {
            $content->comments()->get()->each->delete();
        });
    }
}
