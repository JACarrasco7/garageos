<?php

namespace App\Modules\VehicleImport\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TemporaryPlate extends Model
{
    protected $fillable = ['import_id', 'plate_number', 'issued_at', 'expires_at'];

    protected $casts = ['issued_at' => 'date', 'expires_at' => 'date'];

    public function vehicleImport(): BelongsTo
    {
        return $this->belongsTo(VehicleImport::class, 'import_id');
    }
}
