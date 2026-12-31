<?php

namespace App\Modules\Vehicle\Support;

use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleMember;
use App\Modules\Vehicle\Models\VehicleShareLink;

/**
 * Permisos efectivos de una visita: invitación aceptada, enlace público nuevo o QR de siempre.
 */
class ShareAccess
{
    /**
     * @param  array<string, bool>  $permissions
     */
    private function __construct(
        private readonly array $permissions,
        public readonly bool $legacy = false,
    ) {}

    public static function forMember(VehicleMember $member): self
    {
        return new self(SharePermissions::fromModel($member));
    }

    public static function forLink(VehicleShareLink $link): self
    {
        return new self(SharePermissions::fromModel($link, false));
    }

    public static function forLegacyQr(Vehicle $vehicle): self
    {
        return new self([
            ...SharePermissions::blank(false),
            'history' => (bool) $vehicle->share_history,
            'photos' => true,
            'invoices' => (bool) ($vehicle->share_history && $vehicle->share_invoices),
            'private' => (bool) $vehicle->share_private,
            'issues' => (bool) $vehicle->share_issues,
            'km' => (bool) $vehicle->share_history,
        ], true);
    }

    public function can(string $permission): bool
    {
        return (bool) ($this->permissions[$permission] ?? false);
    }

    public function actions(): array
    {
        return [
            'add_maintenance' => $this->can('add_maintenance'),
            'update_km' => $this->can('update_km'),
            'add_issues' => $this->can('add_issues'),
        ];
    }
}
