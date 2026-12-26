<?php

namespace App\Modules\Vehicle\Actions;

use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\HistorySummary;
use App\Modules\Vehicle\Support\KmTimeline;
use App\Modules\Vehicle\Support\ShareQr;
use Barryvdh\DomPDF\Facade\Pdf;

class GenerateVehicleReportAction
{
    /**
     * Informe para enseñar a un comprador: sin bastidor, costes, precio de compra ni notas.
     */
    public function execute(Vehicle $vehicle): string
    {
        $entries = $vehicle->maintenanceEntries()->with(['document', 'workshop:id,name'])->orderByDesc('service_date')->get();
        $timeline = KmTimeline::for($vehicle);

        return Pdf::loadView('pdf.vehicle-report', [
            'vehicle' => $vehicle->loadMissing('specs'),
            'entries' => $entries,
            'summary' => HistorySummary::from($entries, $timeline),
            'perYear' => $timeline->perYear(),
            'itvExpiry' => $vehicle->documents()->where('type', 'itv')->max('expiry_date'),
            'shareUrl' => route('public.vehicles.show', $vehicle->qr_token),
            'qr' => ShareQr::dataUri($vehicle),
        ])->output();
    }
}
