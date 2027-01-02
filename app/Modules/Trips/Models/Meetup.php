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

    public function waitlist(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'meetup_waitlist')->withPivot('club_car_id')->withTimestamps();
    }

    public static function photoRules(): array
    {
        return self::photoRulesFor(self::MAX_PHOTOS_PER_ATTENDEE);
    }

    public function isFull(): bool
    {
        return $this->max_attendees !== null && $this->attendees_count >= $this->max_attendees;
    }

    public function isShareable(): bool
    {
        return $this->cancelled_at === null && $this->hidden_at === null;
    }

    /** Una quedada pasada o cancelada no se edita. */
    public function isEditable(): bool
    {
        return $this->cancelled_at === null
            && $this->hidden_at === null
            && $this->starts_at !== null
            && ! $this->starts_at->isPast();
    }

    public function shareText(): string
    {
        return implode(' · ', [
            $this->title,
            $this->starts_at->locale('es')->isoFormat('dddd, D [de] MMMM, HH:mm'),
            $this->city,
        ]);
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
        return $this->remainingPhotos(self::MAX_PHOTOS_PER_ATTENDEE, $userId);
    }
}
