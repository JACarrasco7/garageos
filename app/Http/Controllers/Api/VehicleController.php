<?php

namespace App\Http\Controllers\Api;

use App\Modules\Maintenance\Models\ServicePack;
use App\Modules\Vehicle\Support\ItvPanel;
use App\Modules\Vehicle\Support\PublicVehicleResolver;
use App\Modules\Vehicle\Support\SharePermissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;

/**
 * @group Vehicle Endpoints
 *
 * APIs para acceso público a datos de vehículos vía QR.
 */
class VehicleController extends ApiController
{
    /**
     * Obtener datos del vehículo por QR token.
     *
     * Respeta lo que el dueño ha decidido compartir en la ficha pública.
     *
     * @urlParam qr_token string required El token QR único del vehículo. Example: abc123def456
     */
    public function show(string $qr_token): JsonResponse
    {
        $resolved = PublicVehicleResolver::resolve($qr_token);

        abort_unless($resolved !== null, 404);

        ['vehicle' => $vehicle, 'access' => $access] = $resolved;

        $vehicle->loadMissing(['documents', 'maintenanceEntries']);

        $showKm = $access->can('km');
        $showPrivate = $access->can('private');

        $documents = $access->can('documents')
            ? $vehicle->documents->where('type', 'itv')->values()
            : collect();

        $maintenance = $access->can('history') ? $vehicle->maintenanceEntries : collect();

        $data = [
            'plate' => $showPrivate ? $vehicle->plate : SharePermissions::maskPlate((string) $vehicle->plate),
            'brand' => $vehicle->brand,
            'model' => $vehicle->model,
            'year' => $vehicle->year,
            'fuel_type' => $vehicle->fuel_type,
            'specs' => $showPrivate && $vehicle->specs ? Arr::only($vehicle->specs->toArray(), ['engine_cc', 'power_hp']) : null,
            'documents' => $documents->map(fn ($d) => [
                'type' => $d->type,
                'title' => $d->title,
                'document_date' => $d->document_date,
                'expiry_date' => $d->expiry_date,
            ]),
            'maintenance' => $maintenance->map(fn ($m) => [
                'type' => $m->type,
                'title' => $m->title,
                'service_date' => $m->service_date->format('Y-m-d'),
                ...($showKm ? ['km_at_service' => $m->km_at_service] : []),
            ]),
        ];

        if ($showKm) {
            $data['current_km'] = $vehicle->current_km;
        }

        if ($showPrivate) {
            $data['vin'] = $vehicle->vin;
        }

        $itv = ItvPanel::shared($vehicle);

        if ($itv !== null) {
            $data['itv'] = $itv;
        }

        return response()->json($data);
    }

    /**
     * Obtener service pack recomendado.
     *
     * @urlParam qr_token string required El token QR único del vehículo.
     * @urlParam type string required Tipo de servicio (aceite, filtros, etc). Example: aceite
     */
    public function servicePack(string $qr_token, string $type): JsonResponse
    {
        $resolved = PublicVehicleResolver::resolve($qr_token);

        abort_unless($resolved !== null, 404);

        $vehicle = $resolved['vehicle'];

        $pack = ServicePack::where('maintenance_type', $type)->first();

        if (! $pack) {
            return response()->json(['error' => 'Service pack not found'], 404);
        }

        return response()->json([
            'vehicle' => $vehicle->brand.' '.$vehicle->model,
            'pack' => $pack,
            'affiliate_links' => $this->generateAffiliateLinks($pack->items),
        ]);
    }

    private function generateAffiliateLinks(array $items): array
    {
        return array_map(fn ($item) => [
            'name' => $item['name'],
            'reference' => $item['reference'],
            'affiliate_url' => "https://autodoc.es/search?q={$item['reference']}&ref=garageos",
        ], $items);
    }
}
