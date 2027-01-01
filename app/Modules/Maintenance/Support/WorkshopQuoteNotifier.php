<?php

namespace App\Modules\Maintenance\Support;

use App\Mail\QuoteStatusMail;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Maintenance\Models\WorkshopQuote;
use App\Support\UserMailer;

/**
 * Avisa a la otra parte de cada cambio de estado: en la app y por correo si lo tiene activado.
 * La clave de envío lleva el estado para que dos pulsaciones no repitan el correo.
 */
final class WorkshopQuoteNotifier
{
    public static function toClient(WorkshopQuote $quote, string $title, string $body): void
    {
        $quote->loadMissing('user');

        Notification::create([
            'user_id' => $quote->user_id,
            'vehicle_id' => $quote->vehicle_id,
            'type' => 'taller',
            'title' => $title,
            'body' => $body,
            'channel' => 'in_app',
            'data' => ['url' => route('quotes.index', [], false)],
        ]);

        if ($quote->user !== null) {
            UserMailer::queue(
                $quote->user,
                new QuoteStatusMail($quote->user, $quote, $title, $body, route('quotes.index'), 'Ver mis presupuestos'),
                'presupuesto',
                "quote-{$quote->status}:{$quote->id}",
            );
        }
    }

    public static function toWorkshop(WorkshopQuote $quote, string $title, string $body): void
    {
        $quote->loadMissing('workshop.user');

        $owner = $quote->workshop?->user;

        if ($owner === null || $owner->id === $quote->user_id) {
            return;
        }

        Notification::create([
            'user_id' => $owner->id,
            'type' => 'taller',
            'title' => $title,
            'body' => $body,
            'channel' => 'in_app',
            'data' => ['url' => route('workshops.mine', [], false)],
        ]);

        UserMailer::queue(
            $owner,
            new QuoteStatusMail($owner, $quote, $title, $body, route('workshops.mine'), 'Ver en mi taller'),
            'presupuesto',
            "quote-{$quote->status}:{$quote->id}",
        );
    }
}
