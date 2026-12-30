<?php

namespace App\Modules\Vehicle\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleSpec extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'technical_variant',
        'engine_code',
        'engine_cc',
        'cylinders',
        'power_hp',
        'fiscal_power',
        'torque_nm',
        'transmission',
        'drive',
        'gears',
        'doors',
        'seats',
        'homologation_code',
        'kerb_weight',
        'gross_weight',
        'axle_weight_front',
        'axle_weight_rear',
        'trailer_weight_unbraked',
        'trailer_weight_braked',
        'length_mm',
        'width_mm',
        'height_mm',
        'wheelbase_mm',
        'front_track_mm',
        'rear_track_mm',
        'tire_size_standard',
        'tire_size_alternate',
    ];

    protected $casts = [
        'engine_cc' => 'integer',
        'cylinders' => 'integer',
        'power_hp' => 'integer',
        'fiscal_power' => 'decimal:2',
        'torque_nm' => 'integer',
        'gears' => 'integer',
        'doors' => 'integer',
        'seats' => 'integer',
        'kerb_weight' => 'integer',
        'gross_weight' => 'integer',
        'axle_weight_front' => 'integer',
        'axle_weight_rear' => 'integer',
        'trailer_weight_unbraked' => 'integer',
        'trailer_weight_braked' => 'integer',
        'length_mm' => 'integer',
        'width_mm' => 'integer',
        'height_mm' => 'integer',
        'wheelbase_mm' => 'integer',
        'front_track_mm' => 'integer',
        'rear_track_mm' => 'integer',
    ];

    /**
     * Get the vehicle that owns these specifications.
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function scopeByEngineSize($query, $cc)
    {
        return $query->where('engine_cc', $cc);
    }

    public function scopeByPowerRange($query, $minHp, $maxHp)
    {
        return $query->whereBetween('power_hp', [$minHp, $maxHp]);
    }

    public function getPowerKwAttribute(): ?float
    {
        return $this->power_hp ? round($this->power_hp * 0.7457, 2) : null;
    }
}
