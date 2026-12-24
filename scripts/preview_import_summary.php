<?php
/**
 * Vista previa rapida de los datos que alimentaran el PDF resumen de importacion.
 * No toca BD: usa los modelos + un VehicleImport real (si existe) o un mock.
 *
 * Uso:
 *   php scripts/preview_import_summary.php [import_id]
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Modules\VehicleImport\Enums\ImportStep;
use App\Modules\VehicleImport\Actions\ImportValuationAction;
use App\Modules\VehicleImport\Models\VehicleImport;

$importId = $argv[1] ?? null;

if ($importId) {
    $import = VehicleImport::with(['importDocuments', 'temporaryPlates'])->find((int) $importId);
    if (!$import) {
        fwrite(STDERR, "Import #$importId no existe.\n");
        exit(1);
    }
} else {
    fwrite(STDERR, "Sin ID: usando mock para revisar estructura del PDF resumen.\n");
    $import = new VehicleImport([
        'brand' => 'Volkswagen',
        'model' => 'Golf VII R-Line',
        'year' => 2019,
        'engine_cc' => 999,
        'power_kw' => 85,
        'co2_emissions' => 109,
        'origin_country' => 'DE',
        'plate_original' => 'B-K 1234',
        'plate_new' => null,
        'vin' => 'WVWZZZ1KZAW123456',
        'purchase_date' => '2025-04-12',
        'arrival_date' => '2025-04-22',
        'current_step' => ImportStep::TAXES,
        'status' => 'pending',
        'needs_homologation' => false,
    ]);
}

$valuation = (new ImportValuationAction)->execute($import);

$payload = [
    'header' => [
        'title' => 'Resumen de Importacion',
        'garageos' => 'GarageOS',
        'generated_at' => now()->toDateTimeString(),
    ],
    'vehicle' => [
        'brand' => $import->brand,
        'model' => $import->model,
        'year' => $import->year,
        'vin' => $import->vin,
        'plate_original' => $import->plate_original,
        'plate_new' => $import->plate_new,
        'origin_country' => $import->origin_country,
        'engine_cc' => $import->engine_cc,
        'power_kw' => $import->power_kw,
        'co2_emissions' => $import->co2_emissions,
        'needs_homologation' => $import->needs_homologation,
    ],
    'status' => [
        'current_step' => $import->current_step?->value,
        'current_step_label' => $import->current_step?->getLabel(),
        'status' => $import->status,
        'progress_percentage' => method_exists($import, 'getProgressPercentage')
            ? $import->getProgressPercentage()
            : null,
    ],
    'budget' => [
        'purchase_price' => $import->purchase_date ? 'see calculator' : null,
        'taxes' => $valuation['taxes'] ?? null,
        'estimated_total' => $valuation['total_cost'] ?? null,
    ],
    'documents_count' => $import->relationLoaded('importDocuments')
        ? $import->importDocuments->count()
        : 0,
    'temporary_plates' => $import->relationLoaded('temporaryPlates')
        ? $import->temporaryPlates->map(fn ($p) => [
            'plate_number' => $p->plate_number,
            'issued_at' => $p->issued_at?->toDateString(),
            'expires_at' => $p->expires_at?->toDateString(),
        ])->all()
        : [],
];

echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;