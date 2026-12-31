<?php

namespace App\Modules\Vehicle\Actions;

use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\HistorySummary;
use App\Modules\Vehicle\Support\ItvPanel;
use App\Modules\Vehicle\Support\KmTimeline;
use App\Modules\Vehicle\Support\SharePermissions;
use App\Modules\Vehicle\Support\ShareQr;
use Barryvdh\DomPDF\Facade\Pdf;

class GenerateVehicleReportAction
{
    /**
     * Informe para enseñar a un comprador: sin bastidor, costes, precio de compra ni notas.
     */
    public function execute(Vehicle $vehicle): string
    {
        return Pdf::loadView('pdf.vehicle-report', $this->viewData($vehicle))->output();
    }

    /**
     * @return array<string, mixed>
     */
    public function viewData(Vehicle $vehicle): array
    {
        $entries = $vehicle->maintenanceEntries()->with(['document', 'workshop:id,name'])->orderByDesc('service_date')->get();
        $timeline = KmTimeline::for($vehicle);
        $itv = ItvPanel::shared($vehicle);

        return [
            'vehicle' => $vehicle->loadMissing('specs'),
            'plate' => $vehicle->share_private ? $vehicle->plate : SharePermissions::maskPlate((string) $vehicle->plate),
            'entries' => $entries,
            'summary' => HistorySummary::from($entries, $timeline),
            'perYear' => $timeline->perYear(),
            'itv' => $itv,
            'itvExpiry' => $itv['next_date'] ?? null,
            'shareUrl' => route('public.vehicles.show', $vehicle->qr_token),
            'qr' => ShareQr::dataUri($vehicle),
        ];
    }
}
