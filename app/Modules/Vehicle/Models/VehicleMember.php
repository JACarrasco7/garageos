<?php

namespace App\Modules\Vehicle\Models;

use App\Models\User;
use App\Modules\Vehicle\Support\ShareAccess;
use App\Modules\Vehicle\Support\SharePermissions;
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
        'can_view_history',
        'can_view_photos',
        'can_view_invoices',
        'can_view_documents',
        'can_view_expenses',
        'can_view_private',
        'can_view_issues',
        'can_view_alerts',
        'can_view_km',
        'can_add_maintenance',
        'can_update_km',
        'can_add_issues',
    ];

    protected $hidden = ['token'];

    protected $casts = [
        'expires_at' => 'datetime',
        'accepted_at' => 'datetime',
        'can_view_history' => 'boolean',
        'can_view_photos' => 'boolean',
        'can_view_invoices' => 'boolean',
        'can_view_documents' => 'boolean',
        'can_view_expenses' => 'boolean',
        'can_view_private' => 'boolean',
        'can_view_issues' => 'boolean',
        'can_view_alerts' => 'boolean',
        'can_view_km' => 'boolean',
        'can_add_maintenance' => 'boolean',
        'can_update_km' => 'boolean',
        'can_add_issues' => 'boolean',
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

    public function access(): ShareAccess
    {
        return ShareAccess::forMember($this);
    }

    /** @return array<string, bool> */
    public function permissions(): array
    {
        return SharePermissions::fromModel($this);
    }
}
