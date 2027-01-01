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

    /** @var array<int, int> segundos de espera creciente entre intentos */
    public array $backoff = [60, 300];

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
            if ($this->canRetry()) {
                throw $e;
            }

            // Agotados los intentos (o sin cola real): se apunta el fallo y la acción que originó el correo sigue.
            EmailFailures::record($this->mail::class, $e);
        }
    }

    public function failed(Throwable $exception): void
    {
        EmailFailures::record($this->mail::class, $exception);
    }

    private function canRetry(): bool
    {
        if ($this->job === null || $this->job->getConnectionName() === 'sync') {
            return false;
        }

        return $this->attempts() < $this->tries;
    }
}
