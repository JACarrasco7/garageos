<?php

namespace App\Models;

use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Alerts\Models\PushSubscription;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\UserBlock;
use App\Modules\Community\Models\UserFollow;
use App\Modules\Documents\Models\Document;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Providers\Models\Provider;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleMember;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Cashier\Billable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'gdpr_consent', 'gdpr_consent_at', 'ai_document_consent_at', 'profile_hidden', 'message_policy', 'alert_in_app', 'alert_by_email', 'email_preferences'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'suspended_at', 'suspended_until', 'suspension_reason', 'suspended_by'])]
class User extends Authenticatable implements MustVerifyEmail
{
    use Billable, HasFactory, HasRoles, Notifiable;

    /** Quien puede abrir una conversación contigo. */
    public const MESSAGE_POLICIES = ['all' => 'Todos', 'nobody' => 'Nadie'];

    public const SUSPENDED_ACTION_ERROR = 'Tu cuenta está suspendida: no puedes publicar, comentar, escribir ni pedir presupuestos.';

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'gdpr_consent' => 'boolean',
            'gdpr_consent_at' => 'timestamp',
            'ai_invoice_consent_at' => 'datetime',
            'ai_document_consent_at' => 'datetime',
            'profile_hidden' => 'boolean',
            'alert_in_app' => 'boolean',
            'alert_by_email' => 'boolean',
            'email_preferences' => 'array',
            'suspended_at' => 'datetime',
            'suspended_until' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /** Suspendida mientras no pase la fecha (sin fecha = indefinida). */
    public function isSuspended(): bool
    {
        return $this->suspended_at !== null
            && ($this->suspended_until === null || $this->suspended_until->isFuture());
    }

    public function acceptsMessagesFromOthers(): bool
    {
        return $this->message_policy !== 'nobody';
    }

    /** Lo que se enseña a la persona suspendida: hasta cuándo y por qué. */
    public function suspensionData(): ?array
    {
        if (! $this->isSuspended()) {
            return null;
        }

        return [
            'until' => $this->suspended_until?->toIso8601String(),
            'reason' => $this->suspension_reason,
        ];
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null;
    }

    /** Tipos de correo de aviso que se pueden elegir en Configuración. */
    public const EMAIL_TYPES = ['itv', 'seguro', 'mensaje', 'presupuesto', 'invitacion'];

    public static function emailTypeLabel(string $type): string
    {
        return [
            'itv' => 'la ITV',
            'seguro' => 'el seguro',
            'mensaje' => 'los mensajes nuevos',
            'presupuesto' => 'los presupuestos',
            'invitacion' => 'las invitaciones',
        ][$type] ?? $type;
    }

    /** @return array<string, bool> */
    public function emailPreferences(): array
    {
        $saved = is_array($this->email_preferences) ? $this->email_preferences : [];

        return collect(self::EMAIL_TYPES)
            ->mapWithKeys(fn (string $type) => [$type => (bool) ($saved[$type] ?? true)])
            ->all();
    }

    public function wantsEmail(string $type): bool
    {
        if (! in_array($type, self::EMAIL_TYPES, true)) {
            return false;
        }

        return $this->emailPreferences()[$type];
    }

    public function setEmailPreference(string $type, bool $enabled): void
    {
        if (! in_array($type, self::EMAIL_TYPES, true)) {
            return;
        }

        $preferences = $this->emailPreferences();
        $preferences[$type] = $enabled;

        $this->forceFill(['email_preferences' => $preferences])->save();
    }

    /** Solo el primer nombre: es lo que se enseña en el foro público. */
    public function shortName(): string
    {
        $parts = preg_split('/\s+/u', trim((string) $this->name), -1, PREG_SPLIT_NO_EMPTY);

        return $parts[0] ?? 'Usuario';
    }

    /** Nombre corto con la inicial del primer apellido: «Ana G.». */
    public function attributionName(): string
    {
        $parts = preg_split('/\s+/u', trim((string) $this->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $first = $parts[0] ?? 'Usuario';

        return isset($parts[1]) ? $first.' '.mb_strtoupper(mb_substr($parts[1], 0, 1)).'.' : $first;
    }

    /**
     * El garaje donde caen sus coches si no elige otro; se crea la primera vez.
     */
    public function defaultGarage(): Garage
    {
        return $this->garages()->oldest('id')->first()
            ?? $this->garages()->create(['name' => 'Mi garaje']);
    }

    public function garages(): HasMany
    {
        return $this->hasMany(Garage::class);
    }

    public function hasVehicles(): bool
    {
        return $this->garages()->whereHas('vehicles')->exists()
            || VehicleMember::query()->where('user_id', $this->id)->accepted()->exists();
    }

    /**
     * Primer coche propio, activo si lo hay: es el atajo «Apuntar» de la barra inferior.
     */
    public function primaryVehicleId(): ?int
    {
        return Vehicle::query()
            ->whereHas('garage', fn (Builder $query) => $query->where('user_id', $this->id))
            ->orderByDesc('is_active')
            ->orderBy('id')
            ->value('id');
    }

    /**
     * Coches propios que se pueden apuntar sin conexión: solo lo justo para la lista guardada.
     *
     * @return array<int, array{id: int, name: string, plate: string}>
     */
    public function offlineVehicles(): array
    {
        return Vehicle::query()
            ->whereHas('garage', fn (Builder $query) => $query->where('user_id', $this->id))
            ->orderByDesc('is_active')
            ->orderBy('id')
            ->get(['id', 'brand', 'model', 'plate'])
            ->map(fn (Vehicle $vehicle) => [
                'id' => $vehicle->id,
                'name' => trim(implode(' ', array_filter([$vehicle->brand, $vehicle->model]))) ?: $vehicle->plate,
                'plate' => $vehicle->plate,
            ])
            ->all();
    }

    public function workshop(): HasOne
    {
        return $this->hasOne(Workshop::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    public function followers(): HasMany
    {
        return $this->hasMany(UserFollow::class, 'followed_id');
    }

    public function following(): HasMany
    {
        return $this->hasMany(UserFollow::class, 'follower_id');
    }

    public function blocksMade(): HasMany
    {
        return $this->hasMany(UserBlock::class, 'blocker_id');
    }

    public function blocksReceived(): HasMany
    {
        return $this->hasMany(UserBlock::class, 'blocked_id');
    }

    public function hasBlocked(User $other): bool
    {
        return $this->blocksMade()->where('blocked_id', $other->id)->exists();
    }

    public function isBlockedFrom(User $other): bool
    {
        return $other->blocksMade()->where('blocked_id', $this->id)->exists();
    }

    /** Ni tú a él ni él a ti. */
    public function isBlockedWith(User $other): bool
    {
        return UserBlock::existsBetween($this->id, $other->id);
    }

    /**
     * Con quién hay bloqueo en cualquier dirección.
     *
     * @return array<int, int>
     */
    public function blockedIds(): array
    {
        return UserBlock::relatedIds($this->id);
    }

    /**
     * Los coches cuelgan del garaje, así que no hay una relación directa con el usuario.
     */
    public function alertRules(): Builder
    {
        return AlertRule::query()->whereHas('vehicle.garage', fn ($q) => $q->where('user_id', $this->id));
    }

    public function documents(): Builder
    {
        return Document::query()->whereHas('vehicle.garage', fn ($q) => $q->where('user_id', $this->id));
    }

    public function provider(): HasOne
    {
        return $this->hasOne(Provider::class);
    }

    public function contact(): HasOne
    {
        return $this->hasOne(Contact::class);
    }

    public function hasAiDocumentConsent(): bool
    {
        return $this->ai_document_consent_at !== null;
    }

    public function grantAiDocumentConsent(): void
    {
        $this->forceFill(['ai_document_consent_at' => now()])->save();
    }

    public function revokeAiDocumentConsent(): void
    {
        $this->forceFill(['ai_document_consent_at' => null])->save();
    }

    // ─── Helper methods for role checking ───

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function isImporter(): bool
    {
        return $this->hasRole('importer');
    }

    public function isUser(): bool
    {
        return $this->hasRole('user');
    }

    /** El último coche que ha enseñado en el club. */
    public function clubCar(): HasOne
    {
        return $this->hasOne(ClubCar::class)->ofMany(['id' => 'max'], fn ($query) => $query->whereNull('hidden_at'));
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('superadmin');
    }

    // ─── Plan / Subscription helpers ───

    /**
     * Resuelve la key del plan actual mapeando stripe_price_id del config.
     * Si no hay suscripción activa, retorna 'free'.
     */
    public function getPlanKey(): string
    {
        if (! $this->subscribed('default')) {
            return 'free';
        }

        $stripePrice = $this->subscription('default')->stripe_price;

        // Buscar qué plan del config tiene este stripe_price_id
        foreach (config('subscription.plans', []) as $key => $plan) {
            if (($plan['stripe_price_id'] ?? null) === $stripePrice) {
                return $key;
            }
        }

        return 'free';
    }

    /**
     * Check if user has access to a specific feature.
     *
     * NOTA: Usa acceso directo al array porque las keys (ej: 'vehicles.create')
     * contienen dots que conflican con el accessor dot-notation de config().
     */
    public function hasFeature(string $feature): bool
    {
        $featureConfig = config('subscription.features')[$feature] ?? [];

        return in_array($this->getPlanKey(), $featureConfig['plans'] ?? []);
    }

    public static function vehicleLimitsEnabled(): bool
    {
        return (bool) config('subscription.vehicle_limit_enabled', false);
    }

    /**
     * Get vehicle limit from current plan (null = unlimited).
     */
    public function getVehicleLimit(): ?int
    {
        if (! self::vehicleLimitsEnabled()) {
            return null;
        }

        $limits = config('subscription.features')['vehicles.create']['limits'] ?? [];

        return $limits[$this->getPlanKey()] ?? null;
    }

    /**
     * Cuenta solo los coches activos: los desactivados no ocupan sitio del tope.
     */
    public function activeVehicleCount(): int
    {
        return (int) $this->garages()->withCount('activeVehicles')->get()->sum('active_vehicles_count');
    }

    /**
     * Check if user can create more vehicles.
     */
    public function canCreateVehicle(): bool
    {
        $limit = $this->getVehicleLimit();
        if ($limit === null) {
            return true;
        }

        return $this->activeVehicleCount() < $limit;
    }

    public function scopeAdmins($query)
    {
        return $query->whereHas('roles', fn ($q) => $q->where('name', 'admin'));
    }

    public function scopeImporters($query)
    {
        return $query->whereHas('roles', fn ($q) => $q->where('name', 'importer'));
    }
}
