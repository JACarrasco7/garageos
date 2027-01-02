<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class CheckProductionCommand extends Command
{
    protected $signature = 'app:comprobar-produccion';

    protected $aliases = ['app:check'];

    protected $description = 'Revisa lo que falta para poner GarageOS en producción sin mostrar valores secretos';

    public function handle(): int
    {
        $failed = 0;

        foreach ($this->checks() as $check) {
            $line = sprintf('[%s] %s: %s', $check['ok'] ? 'OK' : 'FALTA', $check['label'], $check['message']);
            $check['ok'] ? $this->line($line) : $this->error($line);

            if (! $check['ok']) {
                $failed++;
            }
        }

        if ($failed > 0) {
            $this->error("Faltan {$failed} comprobaciones para producción.");

            return self::FAILURE;
        }

        $this->info('Todo lo comprobable para producción está bien.');

        return self::SUCCESS;
    }

    /**
     * @return array<int, array{label: string, ok: bool, message: string}>
     */
    private function checks(): array
    {
        $queue = (string) config('queue.default');
        $queueOff = in_array(strtolower($queue), ['', 'sync', 'null'], true);
        $disks = (array) config('backup.backup.destination.disks', []);
        $remoteDisk = array_filter($disks, fn ($disk) => $disk !== 'local' && $disk !== 'public');
        $heartbeat = (int) Cache::get('schedule:heartbeat', 0);
        $schedulerAlive = $heartbeat > 0 && $heartbeat >= now()->subMinutes(5)->timestamp;
        $hasAi = filled(config('services.document_ai.openrouter.key')) || filled(config('services.deepseek.api_key'));
        $storage = storage_path('app');
        $storageOk = is_dir($storage) && is_writable($storage);
        $httpsOk = str_starts_with((string) config('app.url'), 'https://') && (bool) config('session.secure');
        $mailer = strtolower((string) config('mail.default'));
        $from = trim((string) config('mail.from.address'));
        $mailerOk = ! in_array($mailer, ['', 'log', 'array', 'null'], true);
        $fromOk = $from !== '' && ! str_ends_with(strtolower($from), '@example.com');
        $mailOk = $mailerOk && $fromOk;

        return [
            [
                'label' => 'Entorno',
                'ok' => config('app.env') === 'production',
                'message' => config('app.env') === 'production' ? 'APP_ENV=production' : 'APP_ENV no es production',
            ],
            [
                'label' => 'Clave de la app',
                'ok' => filled(config('app.key')),
                'message' => filled(config('app.key')) ? 'APP_KEY definida' : 'falta APP_KEY (php artisan key:generate)',
            ],
            [
                'label' => 'Modo depuración',
                'ok' => ! config('app.debug'),
                'message' => config('app.debug') ? 'APP_DEBUG debe ser false en producción' : 'APP_DEBUG desactivado',
            ],
            [
                'label' => 'HTTPS',
                'ok' => $httpsOk,
                'message' => $httpsOk ? 'APP_URL empieza por https y la cookie de sesión es segura' : 'usa APP_URL con https y SESSION_SECURE_COOKIE=true',
            ],
            [
                'label' => 'Correo',
                'ok' => $mailOk,
                'message' => $mailOk
                    ? 'correo real configurado'
                    : ($mailerOk
                        ? 'falta el remitente: define MAIL_FROM_ADDRESS con una dirección válida'
                        : 'configura el envío de correo (MAIL_MAILER distinto de log) y el remitente'),
            ],
            [
                'label' => 'Cola',
                'ok' => ! $queueOff,
                'message' => $queueOff
                    ? 'QUEUE_CONNECTION no puede ser sync: hace falta un worker (php artisan queue:work)'
                    : "cola configurada ({$queue}); recuerda el worker php artisan queue:work",
            ],
            [
                'label' => 'Programador',
                'ok' => $schedulerAlive,
                'message' => $schedulerAlive
                    ? 'el programador se ha ejecutado hace menos de 5 minutos'
                    : 'falta la tarea cada minuto: php artisan schedule:run',
            ],
            [
                'label' => 'Copias',
                'ok' => $remoteDisk !== [],
                'message' => $remoteDisk !== []
                    ? 'hay un disco de copias fuera del servidor'
                    : 'BACKUP_DISKS solo apunta a discos locales: añade uno externo',
            ],
            [
                'label' => 'Claves de IA',
                'ok' => $hasAi,
                'message' => $hasAi ? 'OpenRouter o DeepSeek configurado' : 'faltan DOC_AI_OPENROUTER_KEY o DEEPSEEK_API_KEY',
            ],
            [
                'label' => 'Disco escribible',
                'ok' => $storageOk,
                'message' => $storageOk ? 'storage/app se puede escribir' : 'storage/app no existe o no se puede escribir',
            ],
        ];
    }
}
