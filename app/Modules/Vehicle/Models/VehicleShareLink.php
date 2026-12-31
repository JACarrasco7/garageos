<?php

namespace App\Modules\Vehicle\Models;

use App\Modules\Vehicle\Support\ShareAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Enlace público adicional para enseñar el coche a un comprador, con sus propios permisos.
 */
class VehicleShareLink extends Model
{
    public const MAX_ACTIVE = 5;

    protected $fillable = [
        'vehicle_id', 'name', 'token', 'revoked_at', 'expires_at',
        'can_view_history',
        'can_view_photos',
        'can_view_invoices',
        'can_view_documents',
        'can_view_expenses',
        'can_view_private',
        'can_view_issues',
        'can_view_alerts',
        'can_view_km',
    ];

    protected $hidden = ['token'];

    protected $casts = [
        'revoked_at' => 'datetime',
        'expires_at' => 'date',
        'can_view_history' => 'boolean',
        'can_view_photos' => 'boolean',
        'can_view_invoices' => 'boolean',
        'can_view_documents' => 'boolean',
        'can_view_expenses' => 'boolean',
        'can_view_private' => 'boolean',
        'can_view_issues' => 'boolean',
        'can_view_alerts' => 'boolean',
        'can_view_km' => 'boolean',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(VehicleShareVisit::class, 'vehicle_share_link_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('revoked_at')
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>=', today()->toDateString()));
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->lt(today());
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function access(): ShareAccess
    {
        return ShareAccess::forLink($this);
    }
}
