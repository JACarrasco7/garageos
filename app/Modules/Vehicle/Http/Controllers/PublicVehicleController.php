<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Documents\Actions\ShowDocumentFileAction;
use App\Modules\Documents\Models\Document;
use App\Modules\Maintenance\Actions\ShowInvoiceAction;
use App\Modules\Maintenance\Models\MaintenancePhoto;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Modules\Vehicle\Models\VehicleShareLink;
use App\Modules\Vehicle\Models\VehicleShareVisit;
use App\Modules\Vehicle\Support\HistorySummary;
use App\Modules\Vehicle\Support\ItvPanel;
use App\Modules\Vehicle\Support\KmTimeline;
use App\Modules\Vehicle\Support\PublicVehicleResolver;
use App\Modules\Vehicle\Support\ShareAccess;
use App\Modules\Vehicle\Support\SharePayload;
use App\Modules\Vehicle\Support\SharePermissions;
use App\Support\Analytics;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class PublicVehicleController extends Controller
{
    public function showByQr(Request $request, string $token): Response
    {
        ['vehicle' => $vehicle, 'access' => $access, 'link' => $link] = $this->resolve($token);

        if ($link !== null) {
            Analytics::record(Analytics::SHARE_LINK_OPENED);
        }

        $this->recordVisit($request, $vehicle, $link);

        $history = $access->can('history');
        $showKm = $access->legacy || $access->can('km');

        $entries = $history
            ? $vehicle->maintenanceEntries()->with(['document', 'workshop:id,name', 'photos:id,maintenance_entry_id'])->orderByDesc('service_date')->get()
            : collect();

        $itv = ItvPanel::shared($vehicle);

        $timeline = $access->can('km') ? KmTimeline::for($vehicle) : null;

        $photos = $access->can('photos')
            ? $vehicle->photos()
                ->whereNotIn('category', VehiclePhoto::PRIVATE_CATEGORIES)
                ->limit(12)
                ->get()
            : collect();

        $showPrivate = $access->can('private');
        $showVin = $access->can('private');

        $vehicleData = [
            'plate' => $showPrivate ? $vehicle->plate : SharePermissions::maskPlate((string) $vehicle->plate),
            'brand' => $vehicle->brand,
            'model' => $vehicle->model,
            'year' => $vehicle->year,
            'fuel_type' => $vehicle->fuel_type,
            'engine_cc' => $showVin ? $vehicle->specs?->engine_cc : null,
            'power_hp' => $showVin ? $vehicle->specs?->power_hp : null,
            'itv_expiry' => $itv['next_date'] ?? null,
        ];

        if ($showKm) {
            $vehicleData['current_km'] = $vehicle->current_km;
        }

        if ($showVin) {
            $vehicleData['vin'] = $vehicle->vin;
        }

        $props = [
            'meta' => [
                'title' => "{$vehicle->brand} {$vehicle->model}".($vehicle->year ? " de {$vehicle->year}" : '').': historial',
                'description' => $this->previewText(
                    $showKm ? $vehicle->current_km : null,
                    $entries->count(),
                    $entries->filter->hasInvoice()->count(),
                ),
                'image' => $photos->isNotEmpty() ? route('public.vehicles.car-photo', [$token, $photos->first()->id]) : null,
                // El enlace es de quien lo recibe: que no salga en buscadores.
                'private' => true,
            ],
            'vehicle' => $vehicleData,
            'photos' => $photos->map(fn ($photo) => [
                'url' => route('public.vehicles.car-photo', [$token, $photo->id]),
                'caption' => $photo->caption,
            ])->values(),
            'historyShared' => $history,
            'summary' => $history && $timeline ? HistorySummary::from($entries, $timeline) : null,
            'kmReadings' => $timeline?->readings->map(fn (array $reading) => Arr::only($reading, ['date', 'km', 'consistent']))->values() ?? [],
            'kmPerYear' => $timeline?->perYear(),
            'entries' => $entries->map(fn ($entry) => [
                'id' => $entry->id,
                'type' => $entry->type,
                'title' => $entry->title,
                'description' => $entry->description,
                'service_date' => $entry->service_date->format('Y-m-d'),
                ...($access->can('km') ? ['km_at_service' => $entry->km_at_service] : []),
                'confirmed_by' => $entry->is_verified ? $entry->workshop?->name : null,
                'photos' => $access->can('photos')
                    ? SharePayload::jobPhotoUrls($entry->photos, 'public.vehicles.job-photo', $token)
                    : [],
                'has_invoice' => $entry->hasInvoice(),
                'invoice_url' => $access->can('invoices') && $entry->hasInvoice()
                    ? route('public.vehicles.invoice', [$token, $entry->id])
                    : null,
                ...($access->can('expenses') ? ['cost' => $entry->cost] : []),
            ])->values(),
        ];

        if ($itv !== null) {
            $props['itv'] = $itv;
        }

        if ($access->can('issues')) {
            $props['issues'] = SharePayload::issues($vehicle, $access);
        }

        if ($access->can('alerts')) {
            $props['alerts'] = SharePayload::alerts($vehicle);
        }

        if ($access->can('documents') || $access->can('invoices')) {
            $props['documents'] = SharePayload::documents($vehicle, $access, 'public.vehicles.document', $token);
        }

        if ($access->can('expenses')) {
            $props['expenses'] = SharePayload::expenses($vehicle, $access);
        }

        return Inertia::render('Vehicle/Public', $props);
    }

    private function previewText(?int $kmValue, int $jobs, int $invoices): string
    {
        $km = $kmValue !== null ? number_format($kmValue, 0, ',', '.').' km' : null;

        if ($jobs === 0) {
            return $km ? "{$km}. Ficha del coche en GarageOS." : 'Ficha del coche en GarageOS.';
        }

        return ($km ? "{$km}. " : '')."{$jobs} ".($jobs === 1 ? 'trabajo apuntado' : 'trabajos apuntados')
            .($invoices > 0 ? ", {$invoices} con factura." : '.');
    }

    public function jobPhoto(string $token, int $photo): SymfonyResponse
    {
        ['vehicle' => $vehicle, 'access' => $access] = $this->resolve($token);

        abort_unless($access->can('photos') && $access->can('history'), 404);

        return MaintenancePhoto::whereHas('entry', fn ($query) => $query->where('vehicle_id', $vehicle->id))
            ->findOrFail($photo)
            ->response();
    }

    public function carPhoto(string $token, int $photo): SymfonyResponse
    {
        ['vehicle' => $vehicle, 'access' => $access] = $this->resolve($token);

        abort_unless($access->can('photos'), 404);

        $photo = VehiclePhoto::where('vehicle_id', $vehicle->id)
            ->whereNotIn('category', VehiclePhoto::PRIVATE_CATEGORIES)
            ->findOrFail($photo);

        return $photo->response();
    }

    public function invoice(string $token, int $entry, ShowInvoiceAction $action): SymfonyResponse
    {
        ['vehicle' => $vehicle, 'access' => $access] = $this->resolve($token);

        abort_unless($access->can('invoices'), 404);

        return $action->execute($vehicle->maintenanceEntries()->findOrFail($entry));
    }

    public function document(string $token, int $document, ShowDocumentFileAction $action): SymfonyResponse
    {
        ['vehicle' => $vehicle, 'access' => $access] = $this->resolve($token);

        abort_if($access->legacy, 404);

        $document = Document::where('vehicle_id', $vehicle->id)->findOrFail($document);
        $allowed = $document->type === 'factura'
            ? $access->can('invoices')
            : $access->can('documents');

        abort_unless($allowed, 404);

        return $action->execute($document);
    }

    /**
     * @return array{vehicle: Vehicle, access: ShareAccess, link: VehicleShareLink|null}
     */
    private function resolve(string $token): array
    {
        $resolved = PublicVehicleResolver::resolve($token);

        abort_unless($resolved !== null, 404);

        return $resolved;
    }

    private function recordVisit(Request $request, Vehicle $vehicle, ?VehicleShareLink $link): void
    {
        if (Analytics::isBot($request) || $this->isOwner($request, $vehicle)) {
            return;
        }

        $ip = $request->ip();

        VehicleShareVisit::create([
            'vehicle_id' => $vehicle->id,
            'vehicle_share_link_id' => $link?->id,
            'ip_hash' => $ip !== null ? hash('sha256', $ip.'|'.config('app.key')) : null,
            'visited_at' => now(),
        ]);
    }

    private function isOwner(Request $request, Vehicle $vehicle): bool
    {
        $user = $request->user();

        return $user !== null && $vehicle->garage()->where('user_id', $user->id)->exists();
    }
}
