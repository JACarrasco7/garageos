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

    public const STATUS_DECLINED = 'declined';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_DONE = 'done';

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
        'valid_until',
        'decline_reason',
        'maintenance_entry_id',
    ];

    protected $casts = [
        'vehicle_year' => 'integer',
        'vehicle_engine_cc' => 'integer',
        'vehicle_power_hp' => 'integer',
        'vehicle_km' => 'integer',
        'amount' => 'decimal:2',
        'responded_at' => 'datetime',
        'valid_until' => 'date',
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

    public function maintenanceEntry(): BelongsTo
    {
        return $this->belongsTo(MaintenanceEntry::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isAnswered(): bool
    {
        return $this->status === self::STATUS_ANSWERED;
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->lt(today());
    }
}
