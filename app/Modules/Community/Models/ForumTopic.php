<?php

namespace App\Modules\Community\Models;

use App\Modules\Community\Models\Concerns\HasPhotos;
use App\Modules\Community\Models\Concerns\Moderated;
use Illuminate\Database\Eloquent\Model;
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
        'last_activity_at' => 'datetime',
        'locked_at' => 'datetime',
        'hidden_at' => 'datetime',
    ];

    public function replies(): HasMany
    {
        return $this->hasMany(ForumReply::class, 'topic_id');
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
