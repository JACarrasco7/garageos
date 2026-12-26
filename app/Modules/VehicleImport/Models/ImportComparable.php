<?php

namespace App\Modules\VehicleImport\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportComparable extends Model
{
    protected $fillable = [
        'import_id',
        'portal',
        'url',
        'motor',
        'cv',
        'year',
        'km',
        'price',
        'location',
        'notes',
    ];

    protected $casts = [
        'cv' => 'integer',
        'km' => 'integer',
        'price' => 'integer',
    ];

    public function vehicleImport(): BelongsTo
    {
        return $this->belongsTo(VehicleImport::class, 'import_id');
    }
}
