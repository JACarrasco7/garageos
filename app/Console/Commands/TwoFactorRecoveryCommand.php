<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Modules\Identity\Services\TwoFactorService;
use Illuminate\Console\Command;

/**
 * Recuperación del segundo paso desde el servidor: si alguien pierde el móvil y los códigos
 * de recuperación, el administrador le quita el segundo paso (pidiendo su correo) y entra
 * con la contraseña como antes.
 */
class TwoFactorRecoveryCommand extends Command
{
    protected $signature = 'two-factor:quitar {email : Correo de la cuenta}';

    protected $description = 'Quita el segundo paso (TOTP) de una cuenta que ha perdido el móvil y los códigos';

    public function handle(TwoFactorService $service): int
    {
        $email = trim((string) $this->argument('email'));
        $user = User::where('email', $email)->first();

        if ($user === null) {
            $this->error("No existe ninguna cuenta con el correo {$email}.");

            return self::FAILURE;
        }

        if (! $user->hasTwoFactor() && blank($user->two_factor_secret)) {
            $this->info("La cuenta {$email} no tiene el segundo paso activado.");

            return self::SUCCESS;
        }

        $service->disable($user);
        $this->info("Segundo paso quitado a {$email}. Ya puede entrar solo con su contraseña; conviene que la cambie y lo vuelva a activar.");

        return self::SUCCESS;
    }
}
