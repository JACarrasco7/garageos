<?php

namespace App\Modules\Maintenance\Actions;

use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\WorkshopQuote;
use App\Modules\Maintenance\Support\WorkshopQuoteNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeclineWorkshopQuoteAction
{
    public function execute(WorkshopQuote $quote, array $data): WorkshopQuote
    {
        $quote = DB::transaction(function () use ($quote, $data) {
            $quote = WorkshopQuote::whereKey($quote->id)->lockForUpdate()->firstOrFail();

            if (! $quote->isPending()) {
                throw ValidationException::withMessages(['quote' => 'Ya has respondido a este presupuesto.']);
            }

            $quote->update([
                'status' => WorkshopQuote::STATUS_DECLINED,
                'decline_reason' => $data['decline_reason'] ?? null,
                'responded_at' => now(),
            ]);

            return $quote;
        });

        $quote->loadMissing('workshop');

        $reason = filled($quote->decline_reason)
            ? $quote->decline_reason
            : MaintenanceEntry::typeLabel((string) $quote->work_type).' · '.trim($quote->vehicle_brand.' '.$quote->vehicle_model);

        WorkshopQuoteNotifier::toClient(
            $quote,
            "{$quote->workshop->name} no puede hacer ese trabajo",
            $reason,
        );

        return $quote;
    }
}
