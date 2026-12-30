<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\AiChatMessage;
use App\Modules\Billing\Models\PlatformFee;
use App\Modules\Vehicle\Models\VehicleMember;
use App\Modules\Vehicle\Models\VehicleTransfer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PurgeExpiredDataCommand extends Command
{
    protected $signature = 'privacy:purge';

    protected $description = 'Borra datos que ya no hace falta guardar según los plazos de conservación';

    public function handle(): int
    {
        $now = now();

        $members = VehicleMember::whereNull('accepted_at')
            ->where('expires_at', '<', $now->copy()->subDays((int) config('retention.expired_invitations_days')))
            ->delete();

        $transfers = VehicleTransfer::whereNull('accepted_at')
            ->where('expires_at', '<', $now->copy()->subDays((int) config('retention.expired_invitations_days')))
            ->delete();

        $logs = ActivityLog::where('created_at', '<', $now->copy()->subDays((int) config('retention.security_logs_days')))->delete();

        $chats = AiChatMessage::where('created_at', '<', $now->copy()->subDays((int) config('retention.ai_chat_days')))->delete();

        $exports = $this->purgeFiles('exports', (int) config('retention.exports_days'), $now);
        $temp = $this->purgeFiles('temp', (int) config('retention.temp_files_days'), $now);

        $invoices = $this->purgeUnconfirmedInvoices((int) config('retention.ai_readings_days'), $now);

        $this->info("Borrados: {$members} invitaciones, {$transfers} traspasos, {$logs} registros, {$chats} mensajes de IA, {$exports} copias, {$temp} temporales, {$invoices} facturas sin confirmar.");

        return self::SUCCESS;
    }

    private function purgeFiles(string $directory, int $days, $now): int
    {
        $disk = Storage::disk('local');

        if ($days < 0 || ! $disk->exists($directory)) {
            return 0;
        }

        $limit = $now->copy()->subDays($days)->getTimestamp();
        $files = collect($disk->allFiles($directory))
            ->filter(fn (string $path) => $disk->lastModified($path) < $limit)
            ->values();

        if ($files->isNotEmpty()) {
            $disk->delete($files->all());
        }

        return $files->count();
    }

    /**
     * Las fotos que sube el escáner de facturas se guardan en invoices/ pero solo valen hasta que
     * se guarda la factura; si nadie las referencia, se borran pasado el plazo.
     */
    private function purgeUnconfirmedInvoices(int $days, $now): int
    {
        $disk = Storage::disk('local');

        if ($days < 0 || ! $disk->exists('invoices')) {
            return 0;
        }

        $referenced = PlatformFee::whereNotNull('invoice_path')->pluck('invoice_path')->flip();
        $limit = $now->copy()->subDays($days)->getTimestamp();

        $files = collect($disk->files('invoices'))
            ->reject(fn (string $path) => $referenced->has($path))
            ->filter(fn (string $path) => $disk->lastModified($path) < $limit)
            ->values();

        if ($files->isNotEmpty()) {
            $disk->delete($files->all());
        }

        return $files->count();
    }
}
