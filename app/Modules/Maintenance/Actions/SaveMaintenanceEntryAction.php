<?php

namespace App\Modules\Maintenance\Actions;

use App\Modules\Alerts\Models\Notification;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Vehicle\Actions\SyncCurrentKmAction;
use App\Modules\Vehicle\Events\KmUpdated;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class SaveMaintenanceEntryAction
{
    public function __construct(private SyncCurrentKmAction $syncKm) {}

    /**
     * Crea la entrada o guarda los cambios de una que ya existe, con su factura.
     */
    public function execute(Vehicle $vehicle, array $data, ?UploadedFile $invoice, ?MaintenanceEntry $entry = null): MaintenanceEntry
    {
        $oldKm = $vehicle->current_km;
        $previousKm = $entry?->km_at_service;

        $entry = DB::transaction(function () use ($vehicle, $data, $invoice, $entry) {
            $oldDocument = $entry?->document;
            $entry ??= $vehicle->maintenanceEntries()->make();
            $entry->fill(Arr::except($data, ['invoice', 'remove_invoice']));

            if ($invoice) {
                // Sin DocumentUploaded: el OCR crearía otra entrada con la misma factura.
                $entry->document_id = $vehicle->documents()->create([
                    'type' => 'factura',
                    'title' => $data['title'],
                    'file_path' => $invoice->store("documents/{$vehicle->id}", 'local'),
                    'file_size' => $invoice->getSize(),
                    'mime_type' => $invoice->getMimeType(),
                    'km_at_time' => $data['km_at_service'],
                    'document_date' => $data['service_date'],
                    'amount' => $data['cost'] ?? null,
                ])->id;
            } elseif ($data['remove_invoice'] ?? false) {
                $entry->document_id = null;
            }

            // Lo que confirmó el taller era esto y no otra cosa.
            if ($entry->isDirty(['type', 'title', 'km_at_service', 'service_date', 'workshop_id'])) {
                $entry->is_verified = false;
            }

            $askWorkshop = $entry->workshop_id !== null && $entry->isDirty('workshop_id');
            $entry->save();

            if ($askWorkshop) {
                $this->askWorkshop($entry);
            }

            if ($oldDocument && $oldDocument->id !== $entry->document_id) {
                $oldDocument->delete();
            }

            return $entry;
        });

        if ($previousKm !== null && $previousKm !== $entry->km_at_service) {
            $this->syncKm->execute($vehicle, $previousKm);
        }

        if ($entry->km_at_service > $vehicle->current_km) {
            $vehicle->update(['current_km' => $entry->km_at_service]);
            KmUpdated::dispatch($vehicle, $oldKm, $vehicle->current_km);
        }

        return $entry->unsetRelation('document');
    }

    private function askWorkshop(MaintenanceEntry $entry): void
    {
        $owner = Workshop::whereKey($entry->workshop_id)->value('user_id');

        if ($owner !== $entry->vehicle->garage->user_id) {
            Notification::create([
                'user_id' => $owner,
                'type' => 'taller',
                'title' => 'Un cliente te pide confirmar un trabajo',
                'body' => $entry->title,
                'channel' => 'in_app',
                'data' => ['url' => route('workshops.mine', [], false)],
            ]);
        }
    }
}
