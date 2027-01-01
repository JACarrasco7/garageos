<?php

namespace App\Modules\Maintenance\Actions;

use App\Mail\QuoteAnsweredMail;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Maintenance\Models\WorkshopQuote;
use App\Support\UserMailer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RespondWorkshopQuoteAction
{
    public function execute(WorkshopQuote $quote, array $data): WorkshopQuote
    {
        $quote = DB::transaction(function () use ($quote, $data) {
            $quote = WorkshopQuote::whereKey($quote->id)->lockForUpdate()->firstOrFail();

            if (! $quote->isPending()) {
                throw ValidationException::withMessages(['quote' => 'Ya has respondido a este presupuesto.']);
            }

            $quote->update([
                'amount' => $data['amount'],
                'response_note' => $data['response_note'] ?? null,
                'valid_until' => $data['valid_until'] ?? null,
                'status' => WorkshopQuote::STATUS_ANSWERED,
                'responded_at' => now(),
            ]);

            Notification::create([
                'user_id' => $quote->user_id,
                'vehicle_id' => $quote->vehicle_id,
                'type' => 'taller',
                'title' => "{$quote->workshop->name} ha respondido a tu presupuesto",
                'body' => $this->summary($quote),
                'channel' => 'in_app',
                'data' => ['url' => route('quotes.index', [], false)],
            ]);

            return $quote;
        });

        $quote->loadMissing(['workshop', 'user']);

        if ($quote->user !== null) {
            UserMailer::queue(
                $quote->user,
                new QuoteAnsweredMail($quote->user, $quote),
                'presupuesto',
                'quote-answer:'.$quote->id,
            );
        }

        return $quote;
    }

    private function summary(WorkshopQuote $quote): string
    {
        $amount = number_format((float) $quote->amount, 2, ',', '.').' €';
        $summary = $quote->response_note ? "{$amount} · {$quote->response_note}" : $amount;

        return $quote->valid_until
            ? "{$summary} · Válido hasta el {$quote->valid_until->format('d/m/Y')}"
            : $summary;
    }
}
