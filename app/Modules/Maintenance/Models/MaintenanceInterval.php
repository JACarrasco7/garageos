<?php

namespace App\Modules\Maintenance\Models;

use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MaintenanceInterval extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'brand',
        'model',
        'type',
        'interval_km',
        'interval_months',
        'description',
        'name',
        'is_suggested',
    ];

    protected $casts = [
        'vehicle_id' => 'integer',
        'interval_km' => 'integer',
        'interval_months' => 'integer',
        'is_suggested' => 'boolean',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function alertRule(): HasOne
    {
        return $this->hasOne(AlertRule::class, 'maintenance_interval_id');
    }

    /**
     * Scope a query to only include generic intervals.
     */
    public function scopeGeneric($query)
    {
        return $query->whereNull('vehicle_id')->whereNull('brand')->whereNull('model');
    }

    /**
     * Scope a query to include intervals for a specific vehicle.
     */
    public function scopeForVehicle($query, $brand, $model)
    {
        return $query->whereNull('vehicle_id')->where(function ($q) use ($brand, $model) {
            $q->where('brand', $brand)
                ->where('model', $model);
        });
    }

    /**
     * Las tareas del plan de un coche concreto.
     */
    public function scopePlan($query)
    {
        return $query->whereNotNull('vehicle_id');
    }
}
