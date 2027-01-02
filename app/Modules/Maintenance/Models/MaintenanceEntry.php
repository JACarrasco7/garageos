<?php

namespace App\Modules\Maintenance\Models;

use App\Models\User;
use App\Modules\Documents\Models\Document;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaintenanceEntry extends Model
{
    use HasFactory;

    public const TYPES = [
        'aceite', 'filtros', 'neumaticos', 'frenos', 'distribucion',
        'embrague', 'bateria', 'liquidos', 'itv', 'revision_general', 'modificacion', 'otro',
    ];

    public const TYPE_LABELS = [
        'aceite' => 'Cambio de aceite', 'filtros' => 'Filtros', 'neumaticos' => 'Neumáticos',
        'frenos' => 'Frenos', 'distribucion' => 'Correa de distribución', 'embrague' => 'Embrague',
        'bateria' => 'Batería', 'liquidos' => 'Líquidos', 'itv' => 'ITV',
        'revision_general' => 'Revisión general', 'modificacion' => 'Modificación', 'otro' => 'Otro trabajo',
    ];

    public static function typeLabel(string $type): string
    {
        return self::TYPE_LABELS[$type] ?? self::TYPE_LABELS['otro'];
    }

    protected $fillable = [
        'vehicle_id',
        'created_by',
        'document_id',
        'workshop_id',
        'type',
        'title',
        'description',
        'km_at_service',
        'service_date',
        'cost',
        'is_verified',
        'notes',
        'itv_station',
        'itv_result',
        'itv_defects',
    ];

    protected $hidden = ['created_by'];

    protected $casts = [
        'km_at_service' => 'integer',
        'service_date' => 'date',
        'cost' => 'decimal:2',
        'is_verified' => 'boolean',
        'itv_defects' => 'array',
    ];

    protected static function booted(): void
    {
        // Si se borra el trabajo, la avería que lo cerró vuelve a estar abierta.
        static::deleting(function (MaintenanceEntry $entry) {
            VehicleIssue::where('maintenance_entry_id', $entry->id)
                ->update(['maintenance_entry_id' => null, 'closed_at' => null]);
        });
    }

    /**
     * Get the vehicle that owns this maintenance entry.
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the document associated with this maintenance entry.
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(MaintenancePhoto::class);
    }

    /** Trabajos apuntados en un taller que el taller aún no ha confirmado. */
    public function scopePendingConfirmation($query)
    {
        return $query->whereNotNull('workshop_id')->where('is_verified', false);
    }

    /**
     * Whether an invoice file is attached to this entry.
     */
    public function hasInvoice(): bool
    {
        return $this->document !== null
            && $this->document->type === 'factura'
            && $this->document->vehicle_id === $this->vehicle_id;
    }

    /**
     * Get the workshop where this maintenance was performed.
     */
    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }
}
