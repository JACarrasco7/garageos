<?php

namespace App\Console\Commands;

use App\Modules\Alerts\Support\WebPushVapid;
use Illuminate\Console\Command;

/**
 * Genera el par de claves VAPID para los avisos en el móvil. Se ejecuta en tu ordenador o en el
 * servidor y se pegan las dos en el .env de Forge. Las claves nunca se escriben en el repositorio.
 */
class WebPushKeysCommand extends Command
{
    protected $signature = 'webpush:claves';

    protected $description = 'Genera las claves VAPID que hay que poner en el .env (VAPID_PUBLIC_KEY y VAPID_PRIVATE_KEY)';

    public function handle(): int
    {
        $keys = WebPushVapid::generateKeys();

        $this->info('Copia estas dos líneas en el .env del servidor (y no las compartas ni las subas al repositorio):');
        $this->newLine();
        $this->line('VAPID_PUBLIC_KEY='.$keys['public_key']);
        $this->line('VAPID_PRIVATE_KEY='.$keys['private_key']);
        $this->newLine();
        $this->line('Opcional: VAPID_SUBJECT=mailto:tu@correo.com');

        return self::SUCCESS;
    }
}
