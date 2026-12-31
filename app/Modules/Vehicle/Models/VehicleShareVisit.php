<?php

namespace App\Modules\Vehicle\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una visita a un enlace público. La IP se guarda como hash, nunca en claro.
 */
class VehicleShareVisit extends Model
{
    protected $fillable = [
        'vehicle_id',
        'vehicle_share_link_id',
        'ip_hash',
        'visited_at',
    ];

    protected $casts = [
        'visited_at' => 'datetime',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function link(): BelongsTo
    {
        return $this->belongsTo(VehicleShareLink::class, 'vehicle_share_link_id');
    }
}
