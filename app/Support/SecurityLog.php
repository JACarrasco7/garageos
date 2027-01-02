<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

class SecurityLog
{
    public const LOGIN_FAILED = 'login_failed';

    public const LOGIN_LOCKED = 'login_locked';

    public const PASSWORD_CHANGED = 'password_changed';

    public const PASSWORD_RESET = 'password_reset';

    public const ACCOUNT_DELETED = 'account_deleted';

    public const VEHICLE_TRANSFER_ACCEPTED = 'vehicle_transfer_accepted';

    public const USER_SUSPENDED = 'user_suspended';

    public const USER_UNSUSPENDED = 'user_unsuspended';

    public static function record(string $event, ?int $userId = null): void
    {
        Log::channel('seguridad')->info($event, [
            'user_id' => $userId,
            'ip' => request()->ip(),
            'at' => now()->toIso8601String(),
        ]);
    }
}
