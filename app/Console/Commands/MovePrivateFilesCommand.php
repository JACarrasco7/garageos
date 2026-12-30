<?php

namespace App\Console\Commands;

use App\Modules\Billing\Models\PlatformFee;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Support\PhotoStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MovePrivateFilesCommand extends Command
{
    protected $signature = 'storage:move-private {--dry-run : Solo enseña lo que movería, sin tocar ficheros}';

    protected $description = 'Pasa al disco privado las facturas de plataforma y las fotos privadas de coche que estaban en el disco público';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $moved = 0;

        PlatformFee::query()
            ->whereNotNull('invoice_path')
            ->where('invoice_path', '!=', '')
            ->orderBy('id')
            ->pluck('invoice_path')
            ->unique()
            ->each(function (string $path) use ($dryRun, &$moved) {
                $moved += $this->transfer($path, $dryRun, 'factura');
            });

        VehiclePhoto::query()
            ->whereIn('category', VehiclePhoto::PRIVATE_CATEGORIES)
            ->where('file_path', 'not like', 'http%')
            ->orderBy('id')
            ->each(function (VehiclePhoto $photo) use ($dryRun, &$moved) {
                $moved += $this->transfer($photo->file_path, $dryRun, 'foto de coche');
                $moved += $this->transfer($photo->thumbnailPath(), $dryRun, 'miniatura de coche');
            });

        $this->info(($dryRun ? 'Se moverían ' : 'Movidos ').$moved.' ficheros.');

        return self::SUCCESS;
    }

    private function transfer(string $path, bool $dryRun, string $label): int
    {
        if (! Storage::disk('public')->exists($path)) {
            return 0;
        }

        if ($dryRun) {
            $this->line("[simulación] {$label}: {$path}");

            return 1;
        }

        return PhotoStore::move($path, 'public', 'local') ? 1 : 0;
    }
}
