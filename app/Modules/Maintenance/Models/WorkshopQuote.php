<?php

namespace App\Modules\Maintenance\Models;

use App\Models\User;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkshopQuote extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_ANSWERED = 'answered';

    protected $fillable = [
        'workshop_id',
        'user_id',
        'vehicle_id',
        'work_type',
        'message',
        'vehicle_brand',
        'vehicle_model',
        'vehicle_year',
        'vehicle_fuel_type',
        'vehicle_engine_cc',
        'vehicle_power_hp',
        'vehicle_km',
        'plate',
        'vin',
        'status',
        'amount',
        'response_note',
        'responded_at',
    ];

    protected $casts = [
        'vehicle_year' => 'integer',
        'vehicle_engine_cc' => 'integer',
        'vehicle_power_hp' => 'integer',
        'vehicle_km' => 'integer',
        'amount' => 'decimal:2',
        'responded_at' => 'datetime',
    ];

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
}
