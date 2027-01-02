<?php

namespace App\Modules\Identity\Services;

use App\Models\User;
use App\Modules\Identity\Support\Totp;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * Segundo paso (TOTP) para todos, opcional. El secreto se guarda cifrado y los códigos de
 * recuperación, con hash: ni la base de datos ni los volcados los enseñan en claro.
 */
final class TwoFactorService
{
    public const RECOVERY_CODES = 8;

    public const MAX_ATTEMPTS = 5;

    public const LOCK_SECONDS = 300;

    /** Cuánto se recuerda el último código aceptado (un día basta: fuera del margen ya no vale). */
    private const COUNTER_TTL = 86_400;

    /** Empieza la activación: guarda un secreto nuevo sin confirmar y lo devuelve. */
    public function begin(User $user): string
    {
        $secret = Totp::generateSecret();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        Cache::forget($this->counterKey($user));

        return $secret;
    }

    /** Confirma con un código válido y entrega los códigos de recuperación en claro (una sola vez). */
    public function confirm(User $user, string $code): ?array
    {
        $secret = $user->two_factor_secret;

        if (blank($secret) || ! $this->acceptCode($user, (string) $secret, $code)) {
            $this->hit($user);

            return null;
        }

        $codes = collect(range(1, self::RECOVERY_CODES))
            ->map(fn () => strtoupper(bin2hex(random_bytes(5))))
            ->values()
            ->all();

        $user->forceFill([
            'two_factor_recovery_codes' => collect($codes)->map(fn (string $code) => Hash::make($code))->all(),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->clear($user);

        return $codes;
    }

    /** Comprueba un código de la app o, si no, uno de recuperación (que se gasta al usarlo). */
    public function verify(User $user, string $code): bool
    {
        if (! $user->hasTwoFactor()) {
            return true;
        }

        $secret = (string) $user->two_factor_secret;

        if ($this->acceptCode($user, $secret, $code)) {
            $this->clear($user);

            return true;
        }

        return $this->useRecoveryCode($user, $code);
    }

    /**
     * Acepta un código de la app solo si es de un tramo (cada 30 s) posterior al último aceptado:
     * así un código ya usado no vale otra vez, ni aunque el margen de reloj lo siga dando por bueno.
     */
    private function acceptCode(User $user, string $secret, string $code): bool
    {
        $counter = Totp::matchingCounter($secret, $code);

        if ($counter === null) {
            return false;
        }

        $key = $this->counterKey($user);
        $last = (int) Cache::get($key, 0);

        if ($counter <= $last) {
            return false;
        }

        Cache::put($key, $counter, self::COUNTER_TTL);

        return true;
    }

    /** ¿Está el usuario bloqueado por demasiados intentos fallidos? */
    public function locked(User $user): bool
    {
        return Cache::has($this->lockKey($user));
    }

    public function lockWaitSeconds(User $user): int
    {
        return max(0, (int) Cache::get($this->lockKey($user), 0) - now()->timestamp);
    }

    public function hit(User $user): void
    {
        $key = $this->attemptKey($user);
        $attempts = (int) Cache::get($key, 0) + 1;

        if ($attempts >= self::MAX_ATTEMPTS) {
            Cache::put($this->lockKey($user), now()->timestamp + self::LOCK_SECONDS, self::LOCK_SECONDS);
            Cache::forget($key);

            return;
        }

        Cache::put($key, $attempts, self::LOCK_SECONDS);
    }

    public function clear(User $user): void
    {
        Cache::forget($this->attemptKey($user));
        Cache::forget($this->lockKey($user));
    }

    /** Quita el segundo paso: pide contraseña en el controlador y aquí solo se borra. */
    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        Cache::forget($this->counterKey($user));

        $this->clear($user);
    }

    private function useRecoveryCode(User $user, string $code): bool
    {
        $code = strtoupper(preg_replace('/[\s-]+/', '', $code) ?? '');
        $hashes = $user->two_factor_recovery_codes ?? [];

        foreach ($hashes as $index => $hash) {
            if (Hash::check($code, $hash)) {
                unset($hashes[$index]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($hashes)])->save();
                $this->clear($user);

                return true;
            }
        }

        return false;
    }

    private function attemptKey(User $user): string
    {
        return 'two-factor:attempts:'.$user->id;
    }

    private function lockKey(User $user): string
    {
        return 'two-factor:locked:'.$user->id;
    }

    private function counterKey(User $user): string
    {
        return 'two-factor:counter:'.$user->id;
    }
}
