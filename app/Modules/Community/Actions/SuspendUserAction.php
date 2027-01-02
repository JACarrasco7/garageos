<?php

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Support\SecurityLog;
use DomainException;

/**
 * Suspender una cuenta: puede entrar, ver y exportar sus coches y borrarse,
 * pero no publicar, comentar, escribir ni pedir presupuestos.
 */
class SuspendUserAction
{
    public const DURATIONS = ['7' => '7 días', '30' => '30 días', 'indefinite' => 'Indefinido'];

    public function canSuspend(User $moderator, User $target): bool
    {
        if ($target->is($moderator) || $target->isSuperAdmin()) {
            return false;
        }

        return $moderator->isSuperAdmin() || ! $target->isAdmin();
    }

    public function suspend(User $moderator, User $target, string $duration, string $reason): void
    {
        if ($target->isSuperAdmin()) {
            throw new DomainException('No se puede suspender a un superadmin.');
        }

        if ($target->is($moderator)) {
            throw new DomainException('No puedes suspenderte a ti mismo.');
        }

        if (! $this->canSuspend($moderator, $target)) {
            throw new DomainException('Solo un superadmin puede suspender a un administrador o moderador.');
        }

        $until = match ($duration) {
            '7' => now()->addDays(7),
            '30' => now()->addDays(30),
            'indefinite' => null,
            default => throw new DomainException('Duración no válida.'),
        };

        $reason = trim($reason);

        if ($reason === '') {
            throw new DomainException('Escribe el motivo de la suspensión.');
        }

        $target->forceFill([
            'suspended_at' => now(),
            'suspended_until' => $until,
            'suspension_reason' => $reason,
            'suspended_by' => $moderator->id,
        ])->save();

        SecurityLog::record(SecurityLog::USER_SUSPENDED, $target->id);
    }

    public function lift(User $target): void
    {
        $target->forceFill([
            'suspended_at' => null,
            'suspended_until' => null,
            'suspension_reason' => null,
            'suspended_by' => null,
        ])->save();

        SecurityLog::record(SecurityLog::USER_UNSUSPENDED, $target->id);
    }
}
