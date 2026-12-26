<?php

namespace App\Modules\Community\Models;

use App\Modules\Community\Models\Concerns\HasPhotos;
use App\Modules\Community\Models\Concerns\Moderated;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ForumTopic extends Model
{
    use HasPhotos;
    use Moderated;

    public const CATEGORIES = [
        'averias' => 'Averías y dudas',
        'mantenimiento' => 'Mantenimiento',
        'modificaciones' => 'Modificaciones',
        'compra' => 'Comprar y vender',
        'general' => 'Charla',
    ];

    protected $fillable = ['user_id', 'category', 'brand', 'model', 'title', 'body', 'last_activity_at'];

    protected $casts = [
        'replies_count' => 'integer',
        'solution_reply_id' => 'integer',
        'last_activity_at' => 'datetime',
        'locked_at' => 'datetime',
        'hidden_at' => 'datetime',
    ];

    public function replies(): HasMany
    {
        return $this->hasMany(ForumReply::class, 'topic_id');
    }

    public function solutionReply(): BelongsTo
    {
        return $this->belongsTo(ForumReply::class, 'solution_reply_id');
    }

    public function follows(): HasMany
    {
        return $this->hasMany(ForumTopicFollow::class, 'topic_id');
    }

    public function isSolved(): bool
    {
        return $this->solution_reply_id !== null;
    }

    public function markSolvedBy(ForumReply $reply): void
    {
        if ($reply->topic_id !== $this->id || $reply->hidden_at !== null) {
            return;
        }

        $this->forceFill(['solution_reply_id' => $reply->id])->save();
    }

    public function clearSolution(): void
    {
        if ($this->solution_reply_id !== null) {
            $this->forceFill(['solution_reply_id' => null])->save();
        }
    }

    public function clearSolutionIf(ForumReply $reply): void
    {
        if ($this->solution_reply_id === $reply->id) {
            $this->clearSolution();
        }
    }

    /**
     * Las respuestas ocultas no cuentan.
     */
    public function refreshActivity(): void
    {
        $this->forceFill([
            'replies_count' => $this->replies()->visible()->count(),
            'last_activity_at' => $this->replies()->visible()->max('created_at') ?? $this->created_at,
        ])->save();
    }

    protected static function booted(): void
    {
        static::deleting(fn (self $topic) => $topic->replies()->get()->each->delete());
    }
}
