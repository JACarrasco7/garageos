<?php

namespace App\Modules\VehicleImport\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportItinerary extends Model
{
    protected $fillable = [
        'import_id',
        'day',
        'segment',
        'duration',
        'cost',
        'notes',
    ];

    protected $casts = [
        'cost' => 'integer',
    ];

    public function vehicleImport(): BelongsTo
    {
        return $this->belongsTo(VehicleImport::class, 'import_id');
    }
}
