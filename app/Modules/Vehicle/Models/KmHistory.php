<?php

namespace App\Modules\Vehicle\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KmHistory extends Model
{
    use HasFactory;

    protected $table = 'km_history';

    protected $fillable = [
        'vehicle_id',
        'created_by',
        'km',
        'recorded_at',
        'source',
        'notes',
    ];

    protected $hidden = ['created_by'];

    protected $casts = [
        'km' => 'integer',
        'recorded_at' => 'date',
        'source' => 'string',
    ];

    /**
     * Get the vehicle that owns this history entry.
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeByVehicle($query, $vehicleId)
    {
        return $query->where('vehicle_id', $vehicleId);
    }

    public function scopeBySource($query, $source)
    {
        return $query->where('source', $source);
    }

    public function scopeRecent($query, $days = 30)
    {
        return $query->where('recorded_at', '>=', now()->subDays($days));
    }
}
