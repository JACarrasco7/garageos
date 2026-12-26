<?php

namespace App\Modules\Expenses\Models;

use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lo que cuesta el coche aparte del mantenimiento. Es privado: nunca sale en el enlace público.
 */
class VehicleExpense extends Model
{
    public const CATEGORIES = [
        'combustible', 'seguro', 'impuesto', 'aparcamiento', 'peaje', 'lavado', 'multa', 'financiacion', 'accesorios', 'otro',
    ];

    protected $fillable = ['vehicle_id', 'category', 'amount', 'spent_at', 'km', 'litres', 'notes'];

    protected $casts = [
        'amount' => 'decimal:2',
        'spent_at' => 'date',
        'km' => 'integer',
        'litres' => 'decimal:2',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
