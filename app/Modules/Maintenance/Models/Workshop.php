<?php

namespace App\Modules\Maintenance\Models;

use App\Models\User;
use App\Modules\Maintenance\Support\WorkshopFilterOptions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Workshop extends Model
{
    use HasFactory;

    public const SOURCE_OSM = 'osm';

    /** Días que vale el enlace firmado de acceso rápido para confirmar trabajos sin cuenta. */
    public const QUICK_ACCESS_DAYS = 7;

    private const ATTRIBUTIONS = [
        self::SOURCE_OSM => 'OpenStreetMap',
    ];

    protected $fillable = [
        'user_id',
        'source',
        'source_id',
        'name',
        'address',
        'city',
        'province',
        'lat',
        'lng',
        'phone',
        'email',
        'website',
        'opening_hours',
        'is_verified',
        'rating',
        'description',
        'logo',
        'services',
        'brands',
    ];

    protected $casts = [
        'lat' => 'decimal:7',
        'lng' => 'decimal:7',
        'is_verified' => 'boolean',
        'services' => 'array',
        'brands' => 'array',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => WorkshopFilterOptions::forget());
        static::deleted(fn () => WorkshopFilterOptions::forget());
    }

    /**
     * Get the user that owns the workshop.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(WorkshopReview::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(WorkshopClaim::class);
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(WorkshopQuote::class);
    }

    public function isUnowned(): bool
    {
        return $this->user_id === null;
    }

    public function attribution(): ?string
    {
        return self::ATTRIBUTIONS[$this->source] ?? null;
    }

    /**
     * Solo los talleres publicados y con dueño pueden recibir presupuestos.
     */
    public function scopeReceivingQuotes($query)
    {
        return $query->where('is_verified', true)->whereNotNull('user_id');
    }

    /**
     * Reseñas que ve el público: las ocultas por moderación no cuentan.
     */
    public function visibleReviews(): HasMany
    {
        return $this->reviews()->whereNull('hidden_at');
    }

    /**
     * Get the maintenance entries associated with this workshop.
     */
    public function maintenanceEntries(): HasMany
    {
        return $this->hasMany(MaintenanceEntry::class);
    }

    /**
     * Scope: Find workshops within a radius (in kilometers) from a point.
     * Uses PostGIS ST_DWithin for indexed spatial queries on PostgreSQL.
     * Falls back to bounding-box filter on SQLite (tests).
     */
    public function scopeNearby($query, float $lat, float $lng, int $radiusKm = 25)
    {
        $connection = $query->getConnection();

        if ($connection->getDriverName() === 'pgsql' && $connection->getSchemaBuilder()->hasColumn('workshops', 'location')) {
            return $query->whereRaw(
                'ST_DWithin(location, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ?)',
                [$lng, $lat, $radiusKm * 1000]
            )->orderByRaw(
                'ST_Distance(location, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography) ASC',
                [$lng, $lat]
            );
        }

        // Sin PostGIS: recuadro por grados (índice rápido) y orden por distancia aproximada.
        $latDelta = $radiusKm / 111.0;
        $cosLat = max(cos(deg2rad($lat)), 0.01);
        $lngDelta = $radiusKm / (111.0 * $cosLat);

        return $query->whereBetween('lat', [$lat - $latDelta, $lat + $latDelta])
            ->whereBetween('lng', [$lng - $lngDelta, $lng + $lngDelta])
            ->orderByRaw('((lat - ?) * (lat - ?)) + (((lng - ?) * (lng - ?)) * ?)', [$lat, $lat, $lng, $lng, $cosLat * $cosLat]);
    }

    /**
     * Get the distance in km from a point to this workshop.
     */
    public function distanceFrom(float $lat, float $lng): ?float
    {
        if (! $this->lat || ! $this->lng) {
            return null;
        }

        $earthRadius = 6371;

        $latFrom = deg2rad((float) $this->lat);
        $lonFrom = deg2rad((float) $this->lng);
        $latTo = deg2rad($lat);
        $lonTo = deg2rad($lng);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) + cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));

        return round($earthRadius * $angle, 2);
    }
}
