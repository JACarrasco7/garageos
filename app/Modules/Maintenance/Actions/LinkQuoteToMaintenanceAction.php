<?php

namespace App\Modules\Maintenance\Actions;

use App\Models\User;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\WorkshopQuote;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LinkQuoteToMaintenanceAction
{
    /**
     * Apunta el presupuesto aceptado en el historial y lo deja enlazado al trabajo.
     */
    public function execute(int $quoteId, MaintenanceEntry $entry, User $user): WorkshopQuote
    {
        return DB::transaction(function () use ($quoteId, $entry, $user) {
            $quote = WorkshopQuote::whereKey($quoteId)->lockForUpdate()->firstOrFail();

            abort_unless($quote->user_id === $user->id, 403);

            if ($quote->status !== WorkshopQuote::STATUS_ACCEPTED || $quote->vehicle_id !== $entry->vehicle_id) {
                throw ValidationException::withMessages(['quote_id' => 'Ese presupuesto ya no se puede apuntar en el historial.']);
            }

            $quote->update([
                'status' => WorkshopQuote::STATUS_DONE,
                'maintenance_entry_id' => $entry->id,
            ]);

            return $quote;
        });
    }
}
