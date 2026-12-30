<?php

namespace App\Modules\Documents\Support;

use App\Modules\Maintenance\Exceptions\DocumentReadingException;
use Illuminate\Support\Facades\Cache;

class DocumentAiQuota
{
    private const PREFIX = 'document-ai:';

    private const TTL_SECONDS = 86_400;

    public function ensure(int $userId): void
    {
        $day = now()->toDateString();
        $perUser = max(1, (int) config('services.document_ai.daily_limit_per_user', 20));

        if ((int) Cache::get(self::PREFIX."user:{$userId}:{$day}", 0) >= $perUser) {
            throw new DocumentReadingException('Has llegado al límite de lecturas de documentos de hoy. Prueba mañana o rellena los datos a mano.', 429);
        }

        $daily = max(1, (int) config('services.document_ai.daily_limit', 60));

        if ((int) Cache::get(self::PREFIX."global:{$day}", 0) >= $daily) {
            throw new DocumentReadingException('Hoy se han agotado las lecturas de documentos con IA. Prueba mañana o rellena los datos a mano.', 429);
        }
    }

    public function consume(int $userId): void
    {
        $day = now()->toDateString();

        foreach ([self::PREFIX."user:{$userId}:{$day}", self::PREFIX."global:{$day}"] as $key) {
            Cache::add($key, 0, self::TTL_SECONDS);
            Cache::increment($key);
        }
    }
}
