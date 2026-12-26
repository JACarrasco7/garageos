<?php

namespace App\Modules\VehicleImport\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportContact extends Model
{
    protected $fillable = [
        'import_id',
        'role',
        'name',
        'phone',
        'email',
        'notes',
    ];

    public function vehicleImport(): BelongsTo
    {
        return $this->belongsTo(VehicleImport::class, 'import_id');
    }
}
