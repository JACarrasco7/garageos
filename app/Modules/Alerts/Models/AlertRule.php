<?php

namespace App\Modules\Alerts\Models;

use App\Modules\Maintenance\Models\MaintenanceInterval;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AlertRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'maintenance_interval_id',
        'type',
        'label',
        'trigger_km',
        'trigger_date',
        'advance_days',
        'advance_km',
        'is_active',
        'last_triggered',
    ];

    public const STAGE_UPCOMING = 'proxima';

    public const STAGE_OVERDUE = 'vencida';

    /** Avisos de la ITV: 60, 30 y 7 días antes y al caducar. */
    public const ITV_ALERT_DAYS = [60, 30, 7];

    public const ITV_STAGE_PREFIX = 'dias_';

    /** Los avisos que se crean y se configuran en cada coche. */
    public const VEHICLE_TYPES = ['itv', 'seguro', 'aceite'];

    /** Los que el usuario puede añadir además. `custom` lleva el nombre que él ponga. */
    public const EXTRA_TYPES = ['impuesto', 'revision', 'neumaticos', 'bateria', 'custom'];

    /** Los que se repiten cada año en la misma fecha. */
    private const YEARLY_TYPES = ['seguro', 'impuesto', 'revision'];

    private const LABELS = [
        'itv' => 'la ITV',
        'seguro' => 'el seguro',
        'aceite' => 'el cambio de aceite',
        'neumaticos' => 'el cambio de neumáticos',
        'revision' => 'la revisión',
        'impuesto' => 'el impuesto de circulación',
        'bateria' => 'el cambio de batería',
        'custom' => 'el aviso',
    ];

    protected $casts = [
        'trigger_km' => 'integer',
        'trigger_date' => 'date',
        'advance_days' => 'integer',
        'advance_km' => 'integer',
        'is_active' => 'boolean',
        'last_triggered' => 'timestamp',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function maintenanceInterval(): BelongsTo
    {
        return $this->belongsTo(MaintenanceInterval::class, 'maintenance_interval_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeConfigured($query)
    {
        return $query->where(fn ($q) => $q->whereNotNull('trigger_date')->orWhereNotNull('trigger_km'));
    }

    protected static function booted(): void
    {
        static::updating(function (AlertRule $rule) {
            if ($rule->isDirty(['trigger_date', 'trigger_km'])) {
                $rule->last_triggered = null;
            }
        });
    }

    /**
     * En qué punto está hoy: null si aún no toca avisar.
     */
    public function stage(): ?string
    {
        $stages = [$this->dateStage(), $this->kmStage()];

        return in_array(self::STAGE_OVERDUE, $stages, true) ? self::STAGE_OVERDUE : ($stages[0] ?? $stages[1]);
    }

    /**
     * Tramo de aviso que toca hoy, con el detalle de los avisos de ITV.
     */
    public function alertStage(): ?string
    {
        if ($this->type === 'itv' && $this->trigger_date) {
            $days = $this->daysLeft();

            if ($days < 0) {
                return self::STAGE_OVERDUE;
            }

            foreach (array_reverse(self::ITV_ALERT_DAYS) as $threshold) {
                if ($days <= $threshold) {
                    return self::ITV_STAGE_PREFIX.$threshold;
                }
            }

            return null;
        }

        return $this->stage();
    }

    /**
     * Identifica el objetivo actual: si el usuario lo cambia, se puede volver a avisar.
     */
    public function target(): string
    {
        return ($this->trigger_date?->toDateString() ?? '-').'|'.($this->trigger_km ?? '-');
    }

    public function label(): string
    {
        return filled($this->attributes['label'] ?? null) ? '«'.$this->attributes['label'].'»' : (self::LABELS[$this->type] ?? self::LABELS['custom']);
    }

    /**
     * El usuario ya lo ha hecho: los anuales pasan al año siguiente y el resto queda sin fecha.
     */
    public function complete(): void
    {
        $next = null;

        if ($this->trigger_date && in_array($this->type, self::YEARLY_TYPES, true)) {
            $next = $this->trigger_date->copy();

            do {
                $next->addYearNoOverflow();
            } while ($next->isPast());
        }

        $this->update(['trigger_date' => $next, 'trigger_km' => null]);
    }

    public function title(): string
    {
        return Str::ucfirst(($this->attributes['label'] ?? null) ?: Str::after($this->label(), ' ')).' · '.$this->vehicle->brand.' '.$this->vehicle->model;
    }

    public function message(): string
    {
        $name = "{$this->vehicle->brand} {$this->vehicle->model}";
        $byKm = $this->kmStage() !== null
            && ($this->dateStage() === null || ($this->kmStage() === self::STAGE_OVERDUE && $this->dateStage() !== self::STAGE_OVERDUE));

        if ($byKm) {
            $left = $this->trigger_km - $this->vehicle->current_km;
            $km = number_format(abs($left), 0, ',', '.');

            return match (true) {
                $left > 0 => "Quedan {$km} km para {$this->label()} de tu {$name}.",
                $left === 0 => "Ya toca {$this->label()} de tu {$name}.",
                default => "Tu {$name} va {$km} km pasado: toca {$this->label()}.",
            };
        }

        if (! $this->trigger_date) {
            return Str::ucfirst($this->label())." de tu {$name}.";
        }

        $days = $this->daysLeft();
        $count = abs($days).' '.(abs($days) === 1 ? 'día' : 'días');
        $subject = Str::ucfirst($this->label())." de tu {$name}";

        return match (true) {
            $days > 0 => "{$subject} vence en {$count}.",
            $days === 0 => "{$subject} vence hoy.",
            default => "{$subject} venció hace {$count}.",
        };
    }

    private function dateStage(): ?string
    {
        if (! $this->trigger_date) {
            return null;
        }

        $days = $this->daysLeft();
        $advance = $this->type === 'itv' ? max($this->advance_days, max(self::ITV_ALERT_DAYS)) : $this->advance_days;

        return $days < 0 ? self::STAGE_OVERDUE : ($days <= $advance ? self::STAGE_UPCOMING : null);
    }

    private function kmStage(): ?string
    {
        if (! $this->trigger_km || ! $this->vehicle) {
            return null;
        }

        $left = $this->trigger_km - $this->vehicle->current_km;

        return $left <= 0 ? self::STAGE_OVERDUE : ($left <= $this->advance_km ? self::STAGE_UPCOMING : null);
    }

    private function daysLeft(): int
    {
        return (int) today()->diffInDays($this->trigger_date->copy()->startOfDay(), false);
    }
}
