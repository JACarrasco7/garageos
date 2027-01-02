<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Últimos fallos de envío de correo, sin guardar el contenido del mensaje.
 */
final class EmailFailures
{
    public const MAX_ERROR_LENGTH = 500;

    public static function record(string $mailable, Throwable $error): void
    {
        $name = class_basename($mailable);
        $message = self::clean($error->getMessage());

        try {
            DB::table('email_failures')->insert([
                'mailable' => Str::limit($name, 140, ''),
                'error' => $message,
                'failed_at' => now(),
            ]);
        } catch (Throwable) {
            // Si no se puede guardar el fallo, el envío y la acción siguen igual.
        }

        Log::error('No se ha podido enviar un correo', [
            'correo' => $name,
            'error' => $message,
        ]);
    }

    /**
     * @return array<int, array{mailable: string, error: string, failed_at: ?string}>
     */
    public static function recent(int $limit = 10): array
    {
        return DB::table('email_failures')
            ->orderByDesc('failed_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => [
                'mailable' => (string) $row->mailable,
                'error' => (string) $row->error,
                'failed_at' => $row->failed_at ? Carbon::parse($row->failed_at)->toIso8601String() : null,
            ])
            ->values()
            ->all();
    }

    /** Quita direcciones de correo, claves y contraseñas para no enseñar datos privados. */
    private static function clean(string $message): string
    {
        $password = (string) config('mail.mailers.smtp.password', '');

        if (strlen($password) >= 4) {
            $message = str_replace($password, '[clave]', $message);
        }

        return SafeText::clean($message, self::MAX_ERROR_LENGTH);
    }
}
