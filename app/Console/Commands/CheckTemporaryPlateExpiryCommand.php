<?php

namespace App\Console\Commands;

use App\Modules\VehicleImport\Enums\ImportStep;
use App\Modules\VehicleImport\Models\TemporaryPlate;
use App\Notifications\TemporaryPlateExpiringNotification;
use Illuminate\Console\Command;

class CheckTemporaryPlateExpiryCommand extends Command
{
    /** Se ejecuta una vez al día, así que avisar en días exactos evita repetir. */
    private const NOTICE_DAYS = [7, 1];

    protected $signature = 'import:check-plates-expiry';

    protected $description = 'Avisa por correo de las matrículas temporales que caducan en una semana o mañana';

    public function handle(): int
    {
        $plates = TemporaryPlate::query()
            ->where(function ($query) {
                foreach (self::NOTICE_DAYS as $days) {
                    $query->orWhereDate('expires_at', today()->addDays($days));
                }
            })
            ->whereHas('vehicleImport', fn ($query) => $query->where('current_step', '!=', ImportStep::COMPLETED->value))
            ->with('vehicleImport.user')
            ->get();

        $plates->each(fn (TemporaryPlate $plate) => $plate->vehicleImport->user->notify(new TemporaryPlateExpiringNotification($plate)));

        $this->info("Avisos enviados: {$plates->count()}");

        return self::SUCCESS;
    }
}
