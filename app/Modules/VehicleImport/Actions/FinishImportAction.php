<?php

namespace App\Modules\VehicleImport\Actions;

use App\Modules\Documents\Models\Document;
use App\Modules\Vehicle\Actions\RegisterVehicleAction;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\VehicleImport\Enums\ImportStep;
use App\Modules\VehicleImport\Models\ImportDocument;
use App\Modules\VehicleImport\Models\VehicleImport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FinishImportAction
{
    public function __construct(private readonly RegisterVehicleAction $register) {}

    /**
     * Da de alta el coche en el garaje y le pasa los papeles de la importación.
     */
    public function execute(VehicleImport $import, array $data): Vehicle
    {
        return DB::transaction(function () use ($import, $data) {
            $vehicle = $this->register->execute([
                ...$data,
                'garage_id' => $import->user->defaultGarage()->id,
                'brand' => $import->brand,
                'model' => $import->model,
                'purchase_date' => $import->purchase_date,
            ]);

            $import->importDocuments->each(fn (ImportDocument $document) => $this->moveToVehicle($document, $vehicle));

            $import->update([
                'vehicle_id' => $vehicle->id,
                'plate_new' => $vehicle->plate,
                'vin' => $vehicle->vin,
                'current_step' => ImportStep::COMPLETED,
                'status' => 'approved',
            ]);

            return $vehicle;
        });
    }

    private function moveToVehicle(ImportDocument $document, Vehicle $vehicle): void
    {
        $disk = Storage::disk('local');

        Document::create([
            'vehicle_id' => $vehicle->id,
            'type' => $document->vehicleDocumentType(),
            'title' => $document->label(),
            'file_path' => $document->file_path,
            'file_size' => $disk->exists($document->file_path) ? $disk->size($document->file_path) : null,
            'mime_type' => $disk->exists($document->file_path) ? $disk->mimeType($document->file_path) : null,
            'parsed_data' => [],
        ]);

        $document->delete();
    }
}
