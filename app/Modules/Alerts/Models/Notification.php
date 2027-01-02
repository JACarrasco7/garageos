<?php

namespace App\Modules\Alerts\Models;

use App\Models\User;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    protected $fillable = [
        'user_id',
        'vehicle_id',
        'type',
        'title',
        'body',
        'channel',
        'data',
        'read_at',
        'sent_at',
    ];

    protected $casts = [
        'data' => 'json',
        'read_at' => 'timestamp',
        'sent_at' => 'timestamp',
        'push_sent_at' => 'timestamp',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function markAsRead(): void
    {
        $this->update(['read_at' => now()]);
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /** Los que se enseñan en la lista y en la campana de la app. */
    public function scopeInApp($query)
    {
        return $query->where('channel', 'in_app');
    }

    public function scopeByVehicle($query, $vehicleId)
    {
        return $query->where('vehicle_id', $vehicleId);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    public function scopeSent($query)
    {
        return $query->whereNotNull('sent_at');
    }
}
