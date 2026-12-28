<?php

namespace App\Modules\Trips\Models;

use App\Modules\Community\Models\Concerns\HasComments;
use App\Modules\Community\Models\Concerns\HasPhotos;
use App\Modules\Community\Models\Concerns\Moderated;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una ruta para conducir: una lista ordenada de puntos [latitud, longitud].
 */
class TripRoute extends Model
{
    use HasComments;
    use HasPhotos;
    use Moderated;

    public const MAX_POINTS = 25;

    public const MAX_PHOTOS_PER_ROUTE = 8;

    public const TAGS = ['curvas', 'miradores', 'buen firme', 'dónde comer', 'puerto de montaña', 'costa'];

    public const LENGTH_UNDER_50 = 'under-50';

    public const LENGTH_50_TO_150 = '50-150';

    public const LENGTH_OVER_150 = 'over-150';

    public const SHORT_LIMIT_KM = 50;

    public const MEDIUM_LIMIT_KM = 150;

    public const LENGTH_FILTERS = [
        self::LENGTH_UNDER_50 => 'Menos de 50 km',
        self::LENGTH_50_TO_150 => 'De 50 a 150 km',
        self::LENGTH_OVER_150 => 'Más de 150 km',
    ];

    private const EARTH_RADIUS_KM = 6371;

    protected $fillable = ['user_id', 'title', 'description', 'region', 'points', 'distance_km', 'tags'];

    protected $casts = ['points' => 'array', 'distance_km' => 'float', 'tags' => 'array', 'hidden_at' => 'datetime'];

    public function marks(): HasMany
    {
        return $this->hasMany(TripRouteMark::class);
    }

    public function recommendations(): HasMany
    {
        return $this->marks()->where('kind', TripRouteMark::RECOMMENDED);
    }

    public static function photoRules(): array
    {
        return self::photoRulesFor(self::MAX_PHOTOS_PER_ROUTE);
    }

    public function canUploadPhotosBy(int $userId): bool
    {
        return $this->user_id === $userId && $this->hidden_at === null;
    }

    public function photosLeft(): int
    {
        return $this->remainingPhotos(self::MAX_PHOTOS_PER_ROUTE);
    }

    public function scopeOfLength(Builder $query, ?string $length): Builder
    {
        return match ($length) {
            self::LENGTH_UNDER_50 => $query->where('distance_km', '<', self::SHORT_LIMIT_KM),
            self::LENGTH_50_TO_150 => $query->whereBetween('distance_km', [self::SHORT_LIMIT_KM, self::MEDIUM_LIMIT_KM]),
            self::LENGTH_OVER_150 => $query->where('distance_km', '>', self::MEDIUM_LIMIT_KM),
            default => $query,
        };
    }

    /**
     * @param  array<int, string>  $tags
     */
    public function scopeWithTags(Builder $query, array $tags): Builder
    {
        foreach ($tags as $tag) {
            $query->whereJsonContains('tags', $tag);
        }

        return $query;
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
