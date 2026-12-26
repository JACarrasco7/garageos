<?php

namespace App\Modules\Maintenance\Actions;

use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Vehicle\Actions\SyncCurrentKmAction;
use Illuminate\Support\Facades\DB;

class DeleteMaintenanceEntryAction
{
    public function __construct(private SyncCurrentKmAction $syncKm) {}

    /**
     * Borra la entrada y su factura.
     */
    public function execute(MaintenanceEntry $entry): void
    {
        DB::transaction(function () use ($entry) {
            $document = $entry->hasInvoice() ? $entry->document : null;
            $entry->delete();
            $document?->delete();
        });

        $this->syncKm->execute($entry->vehicle, $entry->km_at_service);
    }
}
