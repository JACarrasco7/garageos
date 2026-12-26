<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Maintenance\Actions\ShowInvoiceAction;
use App\Modules\Maintenance\Models\MaintenancePhoto;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Modules\Vehicle\Support\HistorySummary;
use App\Modules\Vehicle\Support\KmTimeline;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class PublicVehicleController extends Controller
{
    public function showByQr(string $token): Response
    {
        $vehicle = Vehicle::with('specs')
            ->where('qr_token', $token)
            ->firstOrFail();

        $entries = $vehicle->share_history
            ? $vehicle->maintenanceEntries()->with(['document', 'workshop:id,name', 'photos:id,maintenance_entry_id'])->orderByDesc('service_date')->get()
            : collect();

        $itv = $vehicle->documents()
            ->where('type', 'itv')
            ->whereNotNull('expiry_date')
            ->orderByDesc('expiry_date')
            ->first();

        $timeline = $vehicle->share_history ? KmTimeline::for($vehicle) : null;

        $photos = $vehicle->photos()
            ->whereNotIn('category', VehiclePhoto::PRIVATE_CATEGORIES)
            ->limit(12)
            ->get();

        // Solo se envían al navegador los campos pensados para un comprador:
        // nada de bastidor, precio de compra, costes ni notas privadas.
        return Inertia::render('Vehicle/Public', [
            'meta' => [
                'title' => "{$vehicle->brand} {$vehicle->model}".($vehicle->year ? " de {$vehicle->year}" : '').': historial',
                'description' => $this->previewText($vehicle, $entries->count(), $entries->filter->hasInvoice()->count()),
                'image' => $photos->isNotEmpty() ? url($photos->first()->url) : null,
                // El enlace es de quien lo recibe: que no salga en buscadores.
                'private' => true,
            ],
            'vehicle' => [
                'plate' => $vehicle->plate,
                'brand' => $vehicle->brand,
                'model' => $vehicle->model,
                'year' => $vehicle->year,
                'fuel_type' => $vehicle->fuel_type,
                'current_km' => $vehicle->current_km,
                'engine_cc' => $vehicle->specs?->engine_cc,
                'power_hp' => $vehicle->specs?->power_hp,
                'itv_expiry' => $itv?->expiry_date->format('Y-m-d'),
            ],
            'photos' => $photos->map(fn ($photo) => ['url' => $photo->url, 'caption' => $photo->caption]),
            'historyShared' => $vehicle->share_history,
            'summary' => $timeline ? HistorySummary::from($entries, $timeline) : null,
            'kmReadings' => $timeline?->readings->map(fn (array $reading) => Arr::only($reading, ['date', 'km', 'consistent']))->values() ?? [],
            'kmPerYear' => $timeline?->perYear(),
            'entries' => $entries->map(fn ($entry) => [
                'id' => $entry->id,
                'type' => $entry->type,
                'title' => $entry->title,
                'description' => $entry->description,
                'service_date' => $entry->service_date->format('Y-m-d'),
                'km_at_service' => $entry->km_at_service,
                'confirmed_by' => $entry->is_verified ? $entry->workshop?->name : null,
                'photos' => $entry->photos->map(fn ($photo) => route('public.vehicles.job-photo', [$vehicle->qr_token, $photo->id])),
                'has_invoice' => $entry->hasInvoice(),
                'invoice_url' => $vehicle->share_invoices && $entry->hasInvoice()
                    ? route('public.vehicles.invoice', [$vehicle->qr_token, $entry->id])
                    : null,
            ])->values(),
        ]);
    }

    private function previewText(Vehicle $vehicle, int $jobs, int $invoices): string
    {
        $km = number_format($vehicle->current_km, 0, ',', '.').' km';

        if ($jobs === 0) {
            return "{$km}. Ficha del coche en GarageOS.";
        }

        return "{$km}. {$jobs} ".($jobs === 1 ? 'trabajo apuntado' : 'trabajos apuntados')
            .($invoices > 0 ? ", {$invoices} con factura." : '.');
    }

    public function jobPhoto(string $token, int $photo): SymfonyResponse
    {
        return MaintenancePhoto::whereHas('entry.vehicle', fn ($query) => $query->where('qr_token', $token)->where('share_history', true))
            ->findOrFail($photo)
            ->response();
    }

    public function invoice(string $token, int $entry, ShowInvoiceAction $action): SymfonyResponse
    {
        $vehicle = Vehicle::where('qr_token', $token)
            ->where('share_history', true)
            ->where('share_invoices', true)
            ->firstOrFail();

        return $action->execute($vehicle->maintenanceEntries()->findOrFail($entry));
    }
}
