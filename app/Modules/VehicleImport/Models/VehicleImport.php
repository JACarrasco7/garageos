<?php

namespace App\Modules\VehicleImport\Models;

use App\Models\User;
use App\Modules\Billing\Models\PaymentIntent;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\VehicleImport\Enums\ImportStep;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class VehicleImport extends Model
{
    use HasFactory;

    private const DAYS_TO_REGISTER = 30;

    protected $table = 'vehicle_imports';

    protected $fillable = [
        'user_id',
        'importer_id',
        'vehicle_id',
        'listing_id',
        'vehicle_import_offer_id',
        'plate_original',
        'vin',
        'plate_new',
        'brand',
        'model',
        'year',
        'engine_cc',
        'power_kw',
        'co2_emissions',
        'origin_country',
        'purchase_date',
        'arrival_date',
        'itv_deadline',
        'delivery_confirmed_at',
        'current_step',
        'needs_homologation',
        'status',
        'rejection_reason',
        'budget_min',
        'budget_max',
        'link',
        'min_year',
        'min_power_kw',
        'color',
        'description',
        'step_completion',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'importer_id');
    }

    protected $casts = [
        'year' => 'integer',
        'engine_cc' => 'integer',
        'power_kw' => 'integer',
        'co2_emissions' => 'integer',
        'purchase_date' => 'date',
        'arrival_date' => 'date',
        'itv_deadline' => 'date',
        'delivery_confirmed_at' => 'datetime',
        'needs_homologation' => 'boolean',
        'step_completion' => 'array',
        'current_step' => ImportStep::class,
    ];

    protected $attributes = [
        'origin_country' => 'DE',
        'current_step' => ImportStep::PURCHASE,
        'needs_homologation' => false,
        'status' => 'pending',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function verification()
    {
        return $this->hasOne(VehicleVerification::class);
    }

    public function transportEvents(): HasMany
    {
        return $this->hasMany(TransportEvent::class);
    }

    public function contract(): HasOne
    {
        return $this->hasOne(ImportContract::class);
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(VehicleImportOffer::class, 'vehicle_import_offer_id');
    }

    public function importDocuments(): HasMany
    {
        return $this->hasMany(ImportDocument::class, 'import_id');
    }

    public function temporaryPlates(): HasMany
    {
        return $this->hasMany(TemporaryPlate::class, 'import_id');
    }

    public function paymentMilestones(): HasMany
    {
        return $this->hasMany(ImportPaymentMilestone::class);
    }

    public function paymentIntents(): HasMany
    {
        return $this->hasMany(PaymentIntent::class);
    }

    public function inspectionItems(): HasMany
    {
        return $this->hasMany(ImportInspectionItem::class, 'import_id');
    }

    public function comparables(): HasMany
    {
        return $this->hasMany(ImportComparable::class, 'import_id');
    }

    public function itinerary(): HasMany
    {
        return $this->hasMany(ImportItinerary::class, 'import_id');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(ImportContact::class, 'import_id');
    }

    public function isStepDone(ImportStep $step): bool
    {
        return isset($this->step_completion[$step->value]);
    }

    /**
     * Marca o desmarca un paso. El orden es una guía: se puede marcar cualquiera.
     */
    public function toggleStep(ImportStep $step): void
    {
        $done = $this->step_completion ?? [];

        if (isset($done[$step->value])) {
            unset($done[$step->value]);
        } else {
            $done[$step->value] = now()->toDateString();
        }

        $pending = collect(ImportStep::checklist())->first(fn (ImportStep $item) => ! isset($done[$item->value]));

        $this->update(['step_completion' => $done, 'current_step' => $pending ?? ImportStep::PLATES]);
    }

    public function isFinished(): bool
    {
        return $this->current_step === ImportStep::COMPLETED;
    }

    /**
     * Quien vive en España tiene 30 días desde que empieza a usar el coche aquí para pedir la matrícula.
     */
    public function registrationDeadline(): ?Carbon
    {
        return $this->arrival_date?->copy()->addDays(self::DAYS_TO_REGISTER);
    }
}
