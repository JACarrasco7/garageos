<?php

namespace App\Modules\Trips\Models;

use App\Models\User;
use App\Modules\Community\Models\Concerns\HasComments;
use App\Modules\Community\Models\Concerns\HasPhotos;
use App\Modules\Community\Models\Concerns\Moderated;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Meetup extends Model
{
    use HasComments;
    use HasPhotos;
    use Moderated;

    public const TAB_UPCOMING = 'upcoming';

    public const TAB_PAST = 'past';

    public const MAX_PHOTOS_PER_ATTENDEE = 3;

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
        return $this->belongsToMany(User::class, 'meetup_attendees')->withPivot('club_car_id')->withTimestamps();
    }

    public static function photoRules(): array
    {
        return [
            'photos' => ['required', 'array', 'min:1', 'max:'.self::MAX_PHOTOS_PER_ATTENDEE],
            'photos.*' => self::PHOTO_ITEM_RULES,
        ];
    }

    public function canUploadPhotosBy(int $userId): bool
    {
        return $this->cancelled_at === null
            && $this->hidden_at === null
            && $this->starts_at->isPast()
            && $this->attendees()->where('users.id', $userId)->exists();
    }

    public function photosLeftFor(int $userId): int
    {
        return max(0, self::MAX_PHOTOS_PER_ATTENDEE - $this->photos()->where('user_id', $userId)->count());
    }
}
