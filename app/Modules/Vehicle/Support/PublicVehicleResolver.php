<?php

namespace App\Modules\Vehicle\Support;

use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleShareLink;

/**
 * Busca el coche de una visita pública por QR o por enlace compartido y dice qué puede ver.
 */
final class PublicVehicleResolver
{
    /**
     * @return array{vehicle: Vehicle, access: ShareAccess, link: VehicleShareLink|null}|null
     */
    public static function resolve(string $token): ?array
    {
        $vehicle = Vehicle::with('specs')->where('qr_token', $token)->first();

        if ($vehicle) {
            if (! $vehicle->isShareActive()) {
                return null;
            }

            return ['vehicle' => $vehicle, 'access' => ShareAccess::forLegacyQr($vehicle), 'link' => null];
        }

        $link = VehicleShareLink::query()
            ->where('token', $token)
            ->whereNull('revoked_at')
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>=', today()->toDateString()))
            ->with('vehicle.specs')
            ->first();

        if (! $link || ! $link->vehicle || ! $link->vehicle->isShareActive()) {
            return null;
        }

        return ['vehicle' => $link->vehicle, 'access' => $link->access(), 'link' => $link];
    }
}
