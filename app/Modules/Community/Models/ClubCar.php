<?php

namespace App\Modules\Community\Models;

use App\Models\User;
use App\Modules\Community\Models\Concerns\HasComments;
use App\Modules\Community\Models\Concerns\Moderated;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Un coche que su dueño ha querido enseñar a los demás. Nunca lleva matrícula, kilómetros ni gastos.
 */
class ClubCar extends Model
{
    use HasComments;
    use Moderated;

    protected $fillable = ['vehicle_id', 'user_id', 'body'];

    protected $casts = ['hidden_at' => 'datetime'];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function likes(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'club_car_likes');
    }

    /** Coches que el usuario tiene publicados y visibles en el club. */
    public function scopeOwnedBy(Builder $query, int $userId): Builder
    {
        return $query->visible()->where('user_id', $userId);
    }

    public function name(): string
    {
        return "{$this->vehicle->brand} {$this->vehicle->model}";
    }
}
