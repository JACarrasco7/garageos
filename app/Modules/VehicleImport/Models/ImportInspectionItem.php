<?php

namespace App\Modules\VehicleImport\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportInspectionItem extends Model
{
    protected $fillable = [
        'import_id',
        'section',
        'order',
        'label',
        'status',
        'notes',
    ];

    protected $casts = [
        'order' => 'integer',
    ];

    public function vehicleImport(): BelongsTo
    {
        return $this->belongsTo(VehicleImport::class, 'import_id');
    }
}
