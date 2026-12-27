<?php

namespace App\Modules\Maintenance\Models;

use App\Models\User;
use App\Modules\Community\Models\Concerns\Moderated;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkshopReview extends Model
{
    use Moderated;

    protected $fillable = [
        'workshop_id',
        'user_id',
        'rating',
        'comment',
        'work_type',
        'vehicle_id',
        'cost',
        'reply',
    ];

    protected $casts = [
        'rating' => 'integer',
        'cost' => 'decimal:2',
        'hidden_at' => 'datetime',
    ];

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function scopeByWorkshop($query, $workshopId)
    {
        return $query->where('workshop_id', $workshopId);
    }

    public function scopeByRating($query, $rating)
    {
        return $query->where('rating', $rating);
    }

    public function scopeRecent($query, $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }
}
