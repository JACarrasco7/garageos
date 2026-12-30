<?php

namespace App\Modules\Documents\Listeners;

use App\Modules\Documents\Events\DocumentUploaded;
use App\Modules\Documents\Jobs\ParseDocumentJob;

class ParseDocumentListener
{
    public function handle(DocumentUploaded $event): void
    {
        // El permiso de circulación solo se guarda: no se lee ni se manda a ningún servicio.
        if ($event->document->type === 'permiso') {
            return;
        }

        ParseDocumentJob::dispatch($event->document);
    }
}
