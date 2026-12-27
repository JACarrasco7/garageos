<?php

namespace App\Modules\Community\Models;

use App\Modules\Community\Models\Concerns\Moderated;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Comment extends Model
{
    use Moderated;

    public const TARGETS = [
        'route' => TripRoute::class,
        'meetup' => Meetup::class,
        'car' => ClubCar::class,
    ];

    public const MAX_LENGTH = 2000;

    protected $fillable = ['user_id', 'body'];

    protected $casts = ['hidden_at' => 'datetime'];

    public function commentable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Borra los comentarios de un contenido que desaparece sin disparar su evento deleting
     * (por ejemplo, al borrar una cuenta en bloque).
     *
     * @param  iterable<int>  $ids
     */
    public static function purgeFor(string $commentableClass, iterable $ids): void
    {
        $ids = collect($ids)->all();

        if ($ids === []) {
            return;
        }

        static::where('commentable_type', $commentableClass)
            ->whereIn('commentable_id', $ids)
            ->get()
            ->each->delete();
    }
}
