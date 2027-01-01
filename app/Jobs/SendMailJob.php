<?php

namespace App\Jobs;

use App\Support\EmailFailures;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 30;

    public function __construct(
        public string $email,
        public Mailable $mail,
        public string $dedupeKey,
    ) {}

    public function handle(): void
    {
        try {
            Mail::to($this->email)->send($this->mail);
        } catch (Throwable $e) {
            // Un fallo del proveedor de correo no puede tumbar la acción que lo originó.
            EmailFailures::record($this->mail::class, $e);
        }
    }

    public function failed(Throwable $exception): void
    {
        EmailFailures::record($this->mail::class, $exception);
    }
}
