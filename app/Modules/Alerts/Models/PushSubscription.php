<?php

namespace App\Modules\Alerts\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PushSubscription extends Model
{
    protected $fillable = [
        'user_id',
        'endpoint',
        'p256dh',
        'auth',
        'content_encoding',
        'user_agent',
        'last_used_at',
    ];

    protected $hidden = [
        'endpoint',
        'p256dh',
        'auth',
    ];

    protected $casts = [
        'last_used_at' => 'timestamp',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function hasKeys(): bool
    {
        return filled($this->p256dh) && filled($this->auth);
    }
}
