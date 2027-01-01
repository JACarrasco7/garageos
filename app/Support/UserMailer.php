<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Contracts\Mail\Mailable;

/**
 * Correos de aviso al usuario: solo si los quiere para ese tipo y sin repetirlos.
 */
final class UserMailer
{
    public static function queue(User $user, Mailable $mail, string $type, string $dedupeKey): bool
    {
        if (! $user->wantsEmail($type)) {
            return false;
        }

        return MailQueue::dispatch((string) $user->email, $mail, $dedupeKey);
    }
}
