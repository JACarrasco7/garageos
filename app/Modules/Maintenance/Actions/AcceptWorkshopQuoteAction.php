<?php

namespace App\Modules\Maintenance\Actions;

use App\Models\User;
use App\Modules\Maintenance\Models\WorkshopQuote;
use App\Modules\Maintenance\Support\WorkshopQuoteNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcceptWorkshopQuoteAction
{
    public function execute(WorkshopQuote $quote, User $user): WorkshopQuote
    {
        $quote = DB::transaction(function () use ($quote, $user) {
            $quote = WorkshopQuote::whereKey($quote->id)->lockForUpdate()->firstOrFail();

            abort_unless($quote->user_id === $user->id, 403);

            if (! $quote->isAnswered()) {
                throw ValidationException::withMessages(['quote' => 'Este presupuesto ya no está esperando tu respuesta.']);
            }

            if ($quote->isExpired()) {
                throw ValidationException::withMessages(['quote' => 'Este presupuesto ha caducado y ya no se puede aceptar.']);
            }

            $quote->update(['status' => WorkshopQuote::STATUS_ACCEPTED]);

            return $quote;
        });

        $amount = number_format((float) $quote->amount, 2, ',', '.').' €';
        $vehicle = trim($quote->vehicle_brand.' '.$quote->vehicle_model);

        WorkshopQuoteNotifier::toWorkshop(
            $quote,
            "{$user->name} ha aceptado tu presupuesto",
            "{$amount} · {$vehicle}",
        );

        return $quote;
    }
}
