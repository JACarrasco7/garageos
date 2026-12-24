<?php

namespace App\Modules\VehicleImport\Actions;

use App\Modules\VehicleImport\Models\VehicleImport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GenerateImportSummaryAction
{
    public function execute(VehicleImport $import): string
    {
        $import->load(['importDocuments']);

        $valuation = (new ImportValuationAction)->execute($import);
        $comparables = collect([]);
        $comparablesAvg = 0;

        $pdf = Pdf::loadView('pdf.import-summary', [
            'import' => $import,
            'valuation' => $this->buildValuationPayload($import, $valuation),
            'comparables' => $comparables,
            'comparables_avg' => $comparablesAvg,
            'documents_verified' => $import->importDocuments->where('is_verified', true)->count(),
            'documents_total' => $import->importDocuments->count(),
        ]);

        $filename = "summaries/import-{$import->id}-" . Str::random(8) . '.pdf';
        Storage::disk('public')->put($filename, $pdf->output());

        return $filename;
    }

    private function buildValuationPayload(VehicleImport $import, array $valuation): array
    {
        return [
            'purchase_price' => $import->budget_min ?? 0,
            'logistics' => 0,
            'itv_dgt' => 100 + 55 + 20,
            'sale_price' => $import->step_data['sale_price'] ?? 0,
            'margin' => ($import->step_data['sale_price'] ?? 0) - $valuation['total_cost'],
            'margin_pct' => ($import->step_data['sale_price'] ?? 0) > 0
                ? (($import->step_data['sale_price'] - $valuation['total_cost']) / $import->step_data['sale_price'])
                : 0,
            'taxes' => $valuation['taxes'],
            'total_cost' => $valuation['total_cost'],
        ];
    }
}