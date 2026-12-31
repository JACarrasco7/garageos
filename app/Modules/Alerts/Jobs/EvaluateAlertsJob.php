<?php

namespace App\Modules\Alerts\Jobs;

use App\Modules\Alerts\Events\AlertTriggered;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Alerts\Models\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Avisa una vez al entrar en el margen y otra al vencer, por cada objetivo (fecha o km).
 */
class EvaluateAlertsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 120;

    private const CHUNK = 200;

    public function failed(Throwable $exception): void
    {
        Log::error('La revisión de avisos ha fallado', ['error' => $exception->getMessage()]);
    }

    public function handle(): void
    {
        AlertRule::query()
            ->active()
            ->configured()
            ->whereHas('vehicle', fn ($q) => $q->where('is_active', true))
            ->with(['vehicle.garage.user', 'vehicle.latestItvInspection'])
            ->chunkById(self::CHUNK, fn ($rules) => $rules->each(function (AlertRule $rule) {
                // Una regla con problemas no deja sin aviso a las demás.
                try {
                    $this->evaluate($rule);
                } catch (Throwable $e) {
                    report($e);
                }
            }));
    }

    private function evaluate(AlertRule $rule): void
    {
        $stage = $rule->alertStage();

        if ($stage === null || $this->alreadySent($rule, $stage)) {
            return;
        }

        event(new AlertTriggered($rule, $stage));

        $rule->update(['last_triggered' => now()]);
    }

    private function alreadySent(AlertRule $rule, string $stage): bool
    {
        return Notification::query()
            ->where('vehicle_id', $rule->vehicle_id)
            ->where('data->rule_id', $rule->id)
            ->where('data->target', $rule->target())
            ->where('data->stage', $stage)
            ->exists();
    }
}
