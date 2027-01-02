<?php

namespace App\Modules\Messaging\Models;

use App\Models\User;
use App\Modules\Community\Models\ContentReport;
use App\Modules\Marketplace\Models\MarketplaceListing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Conversation extends Model
{
    protected $table = 'conversations';

    protected $fillable = [
        'buyer_id',
        'seller_id',
        'listing_id',
        'subject',
        'status',
        'last_message_at',
        'buyer_archived_at',
        'seller_archived_at',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
        'buyer_archived_at' => 'datetime',
        'seller_archived_at' => 'datetime',
        'status' => 'string',
    ];

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(MarketplaceListing::class, 'listing_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('created_at', 'asc');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    /** La conversación se puede denunciar entera como contenido denunciable. */
    public function reports(): MorphMany
    {
        return $this->morphMany(ContentReport::class, 'reportable');
    }

    public function unreadMessages(): HasMany
    {
        return $this->messages()->where('is_read', false);
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where(function ($q) use ($userId) {
            $q->where('buyer_id', $userId)
                ->orWhere('seller_id', $userId);
        });
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeNotArchivedBy($query, int $userId)
    {
        return $query->where(function ($query) use ($userId) {
            $query->where('buyer_id', '!=', $userId)->orWhereNull('buyer_archived_at');
        })->where(function ($query) use ($userId) {
            $query->where('seller_id', '!=', $userId)->orWhereNull('seller_archived_at');
        });
    }

    public function archiveFor(int $userId): void
    {
        $column = $this->buyer_id === $userId ? 'buyer_archived_at' : 'seller_archived_at';

        $this->forceFill([$column => now()])->save();
    }

    public function getOtherUser($userId)
    {
        return $this->buyer_id === $userId ? $this->seller : $this->buyer;
    }

    public function markAsRead($userId)
    {
        $this->messages()
            ->where('sender_id', '!=', $userId)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
    }

    /** Limpia el archivado de los dos lados al volver a escribir. */
    public function unarchive(): void
    {
        $this->forceFill(['buyer_archived_at' => null, 'seller_archived_at' => null])->save();
    }

    /** La conversación de dos personas sin anuncio de por medio (en cualquier orden). */
    public static function betweenUsers(int $a, int $b)
    {
        return static::query()->whereNull('listing_id')
            ->where(function ($q) use ($a, $b) {
                $q->where(fn ($inner) => $inner->where('buyer_id', $a)->where('seller_id', $b))
                    ->orWhere(fn ($inner) => $inner->where('buyer_id', $b)->where('seller_id', $a));
            });
    }
}
