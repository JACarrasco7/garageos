<?php

namespace App\Modules\Maintenance\Actions;

use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Vehicle\Actions\SyncCurrentKmAction;
use Illuminate\Support\Facades\DB;

class DeleteMaintenanceEntryAction
{
    public function __construct(private SyncCurrentKmAction $syncKm) {}

    /**
     * Borra la entrada, su factura y sus fotos.
     */
    public function execute(MaintenanceEntry $entry): void
    {
        DB::transaction(function () use ($entry) {
            $document = $entry->hasInvoice() ? $entry->document : null;
            // Una a una para que cada foto borre también su fichero.
            $entry->photos->each->delete();
            $entry->delete();
            $document?->delete();
        });

        if ($entry->km_at_service !== null) {
            $this->syncKm->execute($entry->vehicle, $entry->km_at_service);
        }
    }
}
