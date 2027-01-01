<?php

namespace App\Support;

use App\Jobs\SendMailJob;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Encola un correo una sola vez y sin romper la acción que lo origina.
 */
final class MailQueue
{
    private const TTL_SECONDS = 604_800;

    public static function dispatch(string $email, Mailable $mail, string $dedupeKey): bool
    {
        $email = trim($email);

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        if (! Cache::add(self::key($dedupeKey), true, self::TTL_SECONDS)) {
            return false;
        }

        try {
            SendMailJob::dispatch($email, $mail, $dedupeKey);
        } catch (Throwable $e) {
            Cache::forget(self::key($dedupeKey));
            EmailFailures::record($mail::class, $e);

            return false;
        }

        return true;
    }

    private static function key(string $dedupeKey): string
    {
        return 'email:'.$dedupeKey;
    }
}
