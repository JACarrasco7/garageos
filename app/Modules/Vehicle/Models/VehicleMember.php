<?php

namespace App\Modules\Vehicle\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Invitación a compartir un coche con alguien de casa. Cuando la acepta queda como miembro.
 */
class VehicleMember extends Model
{
    public const DAYS_VALID = 7;

    public const MAX_MEMBERS = 5;

    protected $fillable = [
        'vehicle_id', 'user_id', 'invited_by', 'token', 'expires_at', 'accepted_at',
    ];

    protected $hidden = ['token'];

    protected $casts = [
        'expires_at' => 'datetime',
        'accepted_at' => 'datetime',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function scopeAccepted(Builder $query): Builder
    {
        return $query->whereNotNull('accepted_at');
    }

    public function isAccepted(): bool
    {
        return $this->accepted_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
