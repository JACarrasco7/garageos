<?php

namespace App\Modules\Documents\Support;

use App\Mail\DocumentAiAlertMail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Avisa al administrador por correo de los fallos del lector. Un correo por
 * motivo y día; si el correo falla, la lectura sigue.
 */
class DocumentAiAlert
{
    private const PREFIX = 'document-ai:alert:';

    private const TTL = 86_400;

    public function modelFailed(string $provider, string $model, string $reason): void
    {
        $this->notifyOnce(
            'model-failed:'.$provider.'|'.$model,
            'Lector de documentos: el modelo '.$provider.'/'.$model.' ha fallado',
            "El modelo {$provider}/{$model} ha fallado (motivo: {$reason}) y queda marcado como caído. El lector usará los siguientes modelos disponibles.",
        );
    }

    public function noFreeModels(): void
    {
        $this->notifyOnce(
            'no-free',
            'Lector de documentos: no hay modelos gratuitos disponibles',
            'El lector de documentos no tiene modelos gratuitos de OpenRouter disponibles ahora mismo. Está usando DeepSeek como respaldo.',
        );
    }

    public function deepseekDailyLimitExceeded(int $uses): void
    {
        $limit = (int) config('services.document_ai.deepseek_daily_alert', 20);

        $this->notifyOnce(
            'deepseek-uses',
            'Lector de documentos: DeepSeek ha pasado de '.$limit.' usos hoy',
            "DeepSeek lleva {$uses} usos hoy en el lector de documentos.",
        );
    }

    private function notifyOnce(string $key, string $subject, string $body): void
    {
        $to = trim((string) config('services.document_ai.admin_email', ''));

        if ($to === '') {
            return;
        }

        if (! Cache::add(self::PREFIX.$key.':'.now()->toDateString(), true, self::TTL)) {
            return;
        }

        try {
            Mail::to($to)->send(new DocumentAiAlertMail($subject, $body));
        } catch (Throwable) {
            // Si el correo falla, la lectura sigue.
        }
    }
}
