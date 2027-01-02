<?php

namespace App\Console\Commands;

use App\Mail\TestMail;
use App\Support\EmailFailures;
use App\Support\SafeText;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class CorreoProbarCommand extends Command
{
    protected $signature = 'correo:probar {email : Dirección a la que enviar el correo de prueba}';

    protected $description = 'Envía un correo de prueba y dice si ha salido o por qué ha fallado';

    public function handle(): int
    {
        $email = trim((string) $this->argument('email'));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Correo no válido: escribe una dirección como nombre@ejemplo.com.');

            return self::FAILURE;
        }

        try {
            Mail::to($email)->send(new TestMail);
        } catch (Throwable $e) {
            EmailFailures::record(TestMail::class, $e);
            $this->error('No se ha podido enviar el correo de prueba: '.$this->reason($e));

            return self::FAILURE;
        }

        $this->info("Correo de prueba enviado a {$email}.");

        return self::SUCCESS;
    }

    private function reason(Throwable $error): string
    {
        $message = $error->getMessage();
        $password = (string) config('mail.mailers.smtp.password', '');

        if ($password !== '') {
            $message = str_replace($password, '[clave]', $message);
        }

        $reason = SafeText::clean($message, EmailFailures::MAX_ERROR_LENGTH);

        return $reason !== '' ? $reason : class_basename($error);
    }
}
