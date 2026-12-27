<?php

namespace App\Modules\Community\Models;

use App\Modules\Community\Models\Concerns\HasPhotos;
use App\Modules\Community\Models\Concerns\Moderated;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ForumReply extends Model
{
    use HasPhotos;
    use Moderated;

    protected $fillable = ['topic_id', 'user_id', 'body'];

    protected $casts = ['hidden_at' => 'datetime'];

    public function topic(): BelongsTo
    {
        return $this->belongsTo(ForumTopic::class, 'topic_id');
    }

    public function helpfulVotes(): HasMany
    {
        return $this->hasMany(ForumReplyHelpfulVote::class, 'reply_id');
    }

    protected static function booted(): void
    {
        static::deleting(fn (self $reply) => $reply->topic?->clearSolutionIf($reply));

        static::updated(function (self $reply) {
            if ($reply->wasChanged('hidden_at') && $reply->hidden_at !== null) {
                $reply->topic?->clearSolutionIf($reply);
            }
        });
    }
}
