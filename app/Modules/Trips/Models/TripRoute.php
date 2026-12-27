<?php

namespace App\Modules\Trips\Models;

use App\Modules\Community\Models\Concerns\HasComments;
use App\Modules\Community\Models\Concerns\Moderated;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una ruta para conducir: una lista ordenada de puntos [latitud, longitud].
 */
class TripRoute extends Model
{
    use HasComments;
    use Moderated;

    public const MAX_POINTS = 25;

    private const EARTH_RADIUS_KM = 6371;

    protected $fillable = ['user_id', 'title', 'description', 'region', 'points', 'distance_km'];

    protected $casts = ['points' => 'array', 'distance_km' => 'float', 'hidden_at' => 'datetime'];

    public function marks(): HasMany
    {
        return $this->hasMany(TripRouteMark::class);
    }

    public function recommendations(): HasMany
    {
        return $this->marks()->where('kind', TripRouteMark::RECOMMENDED);
    }

    /**
     * Suma en línea recta entre puntos: por carretera siempre es algo más.
     *
     * @param  array<int, array{0: float, 1: float}>  $points
     */
    public static function distance(array $points): float
    {
        $total = 0;

        for ($i = 1; $i < count($points); $i++) {
            [$lat1, $lng1] = array_map('deg2rad', $points[$i - 1]);
            [$lat2, $lng2] = array_map('deg2rad', $points[$i]);
            $a = sin(($lat2 - $lat1) / 2) ** 2 + cos($lat1) * cos($lat2) * sin(($lng2 - $lng1) / 2) ** 2;
            $total += 2 * self::EARTH_RADIUS_KM * asin(min(1, sqrt($a)));
        }

        return round($total, 1);
    }

    protected static function booted(): void
    {
        static::saving(fn (self $route) => $route->distance_km = self::distance($route->points));
    }
}
