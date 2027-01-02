<?php

namespace App\Modules\Vehicle\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Oferta de entregar un coche a otra persona. Quien abre el enlace y acepta se lo queda.
 */
class VehicleTransfer extends Model
{
    public const DAYS_VALID = 14;

    protected $fillable = [
        'vehicle_id', 'from_user_id', 'to_user_id', 'token', 'include_invoices', 'show_open_issues', 'expires_at', 'accepted_at',
    ];

    protected $hidden = ['token'];

    protected $casts = [
        'include_invoices' => 'boolean',
        'show_open_issues' => 'boolean',
        'expires_at' => 'datetime',
        'accepted_at' => 'datetime',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function from(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('accepted_at')->where('expires_at', '>', now());
    }
}
