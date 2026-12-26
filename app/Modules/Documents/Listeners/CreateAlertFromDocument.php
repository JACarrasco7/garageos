<?php

namespace App\Modules\Documents\Listeners;

use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Documents\Events\DocumentProcessed;

class CreateAlertFromDocument
{
    public function handle(DocumentProcessed $event): void
    {
        $document = $event->document;

        if (! in_array($document->type, ['itv', 'seguro'], true) || ! $document->expiry_date) {
            return;
        }

        $rule = AlertRule::firstOrNew(['vehicle_id' => $document->vehicle_id, 'type' => $document->type]);

        // Subir un papel antiguo no debe atrasar el aviso.
        if (! $rule->trigger_date || $document->expiry_date->gt($rule->trigger_date)) {
            $rule->fill(['trigger_date' => $document->expiry_date])->save();
        }
    }
}
