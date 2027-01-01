<?php

namespace App\Modules\Maintenance\Actions;

use App\Models\User;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\WorkshopQuote;
use App\Modules\Maintenance\Support\WorkshopQuoteNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RejectWorkshopQuoteAction
{
    public function execute(WorkshopQuote $quote, User $user): WorkshopQuote
    {
        $quote = DB::transaction(function () use ($quote, $user) {
            $quote = WorkshopQuote::whereKey($quote->id)->lockForUpdate()->firstOrFail();

            abort_unless($quote->user_id === $user->id, 403);

            if (! $quote->isAnswered()) {
                throw ValidationException::withMessages(['quote' => 'Este presupuesto ya no está esperando tu respuesta.']);
            }

            $quote->update(['status' => WorkshopQuote::STATUS_REJECTED]);

            return $quote;
        });

        WorkshopQuoteNotifier::toWorkshop(
            $quote,
            "{$user->name} ha rechazado tu presupuesto",
            MaintenanceEntry::typeLabel((string) $quote->work_type).' · '.trim($quote->vehicle_brand.' '.$quote->vehicle_model),
        );

        return $quote;
    }
}
