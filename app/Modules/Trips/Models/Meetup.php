<?php

namespace App\Modules\Trips\Models;

use App\Models\User;
use App\Modules\Community\Models\Concerns\HasComments;
use App\Modules\Community\Models\Concerns\Moderated;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Meetup extends Model
{
    use HasComments;
    use Moderated;

    protected $fillable = [
        'user_id', 'trip_route_id', 'title', 'description', 'place', 'city', 'starts_at', 'max_attendees', 'cancelled_at',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'max_attendees' => 'integer',
        'cancelled_at' => 'datetime',
        'hidden_at' => 'datetime',
    ];

    public function route(): BelongsTo
    {
        return $this->belongsTo(TripRoute::class, 'trip_route_id');
    }

    public function attendees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'meetup_attendees')->withTimestamps();
    }
}
