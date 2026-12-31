<?php

namespace App\Modules\Vehicle\Models;

use App\Enums\FuelType;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Documents\Models\Document;
use App\Modules\Expenses\Models\VehicleExpense;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\MaintenanceInterval;
use App\Modules\Maintenance\Models\VehicleIssue;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;
use Laravel\Scout\Searchable;

class Vehicle extends Model
{
    use HasFactory;
    use Searchable;

    protected $attributes = [
        'share_enabled' => true,
    ];

    protected $fillable = [
        'garage_id',
        'plate',
        'vin',
        'qr_token',
        'share_history',
        'share_invoices',
        'share_itv',
        'share_enabled',
        'share_expires_at',
        'share_issues',
        'share_private',
        'itv_is_turismo',
        'brand',
        'model',
        'generation',
        'commercial_name',
        'year',
        'registration_date',
        'fuel_type',
        'eco_label',
        'emissions_co2',
        'official_consumption',
        'color',
        'current_km',
        'purchase_date',
        'purchase_price',
        'photo',
        'is_active',
        'data_origin',
    ];

    protected $casts = [
        'data_origin' => 'array',
        'parts' => 'array',
        'fuel_type' => FuelType::class,
        'eco_label' => 'string',
        'year' => 'integer',
        'emissions_co2' => 'integer',
        'current_km' => 'integer',
        'registration_date' => 'date',
        'purchase_date' => 'date',
        'purchase_price' => 'decimal:2',
        'official_consumption' => 'decimal:1',
        'is_active' => 'boolean',
        'share_history' => 'boolean',
        'share_invoices' => 'boolean',
        'share_itv' => 'boolean',
        'share_enabled' => 'boolean',
        'share_expires_at' => 'date',
        'share_issues' => 'boolean',
        'share_private' => 'boolean',
        'itv_is_turismo' => 'boolean',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function ($vehicle) {
            if (empty($vehicle->qr_token)) {
                $vehicle->qr_token = Str::random(64);
            }
        });
    }

    public static function normalizePlate(string $plate): string
    {
        return Str::upper(str_replace([' ', '-'], '', $plate));
    }

    public static function plateInUseByUser(int $userId, string $plate, ?int $ignoreId = null): bool
    {
        return static::query()
            ->whereHas('garage', fn ($query) => $query->where('user_id', $userId))
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->pluck('plate')
            ->contains(fn (string $existing) => static::normalizePlate($existing) === $plate);
    }

    public function garage(): BelongsTo
    {
        return $this->belongsTo(Garage::class);
    }

    public function photos()
    {
        return $this->hasMany(VehiclePhoto::class)->orderBy('sort_order')->orderBy('id');
    }

    /** La portada: la primera foto que puede ver un comprador. */
    public function coverUrl(): ?string
    {
        return $this->photos->first(fn (VehiclePhoto $photo) => ! $photo->isPrivate())?->thumbnail_url;
    }

    public function specs(): HasOne
    {
        return $this->hasOne(VehicleSpec::class);
    }

    public function kmHistory(): HasMany
    {
        return $this->hasMany(KmHistory::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function maintenanceEntries(): HasMany
    {
        return $this->hasMany(MaintenanceEntry::class);
    }

    public function maintenancePlanItems(): HasMany
    {
        return $this->hasMany(MaintenanceInterval::class, 'vehicle_id');
    }

    public function latestItvInspection(): HasOne
    {
        return $this->hasOne(MaintenanceEntry::class)->ofMany(
            ['service_date' => 'max', 'id' => 'max'],
            fn ($query) => $query->where('type', 'itv'),
        );
    }

    public function issues(): HasMany
    {
        return $this->hasMany(VehicleIssue::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(VehicleExpense::class);
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(VehicleTransfer::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(VehicleMember::class);
    }

    public function shareLinks(): HasMany
    {
        return $this->hasMany(VehicleShareLink::class);
    }

    public function shareVisits(): HasMany
    {
        return $this->hasMany(VehicleShareVisit::class);
    }

    public function isShareActive(): bool
    {
        return $this->share_enabled && ($this->share_expires_at === null || ! $this->share_expires_at->lt(today()));
    }

    public function alertRules(): HasMany
    {
        return $this->hasMany(AlertRule::class);
    }

    public function toSearchableArray(): array
    {
        return [
            'brand' => $this->brand,
            'model' => $this->model,
            'plate' => $this->plate,
            'year' => $this->year,
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByBrand($query, $brand)
    {
        return $query->where('brand', $brand);
    }

    public function scopeByFuelType($query, $fuelType)
    {
        return $query->where('fuel_type', $fuelType);
    }

    public function scopeByYearRange($query, $from, $to)
    {
        return $query->whereBetween('year', [$from, $to]);
    }

    public function scopeByGarage($query, $garageId)
    {
        return $query->where('garage_id', $garageId);
    }

    /**
     * El motor en una línea, como lo contaría su dueño. Nunca incluye la matrícula.
     */
    public function engineLabel(): ?string
    {
        if (filled($this->commercial_name)) {
            return $this->commercial_name;
        }

        $fuel = match ($this->fuel_type?->value) {
            'diesel' => 'diésel',
            'hibrido' => 'híbrido',
            'electrico' => 'eléctrico',
            'glp' => 'GLP',
            default => $this->fuel_type?->value,
        };

        $parts = array_filter([
            $this->specs?->power_hp ? "{$this->specs->power_hp} CV" : null,
            $this->specs?->engine_cc
                ? number_format($this->specs->engine_cc / 1000, 1, '.', '').($fuel ? " {$fuel}" : '')
                : $fuel,
        ]);

        return $parts ? implode(' · ', $parts) : null;
    }
}
