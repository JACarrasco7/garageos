<?php

use App\Jobs\SendMailJob;
use App\Mail\NewMessageMail;
use App\Models\User;
use App\Modules\Messaging\Models\Conversation;
use App\Modules\Messaging\Models\Message;
use App\Support\EmailFailures;
use App\Support\MailQueue;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;

function failingMail(User $recipient, string $body = 'Hola'): NewMessageMail
{
    $sender = User::factory()->create();
    $conversation = Conversation::create([
        'buyer_id' => $recipient->id, 'seller_id' => $sender->id, 'subject' => 'Coche', 'status' => 'active',
    ]);
    $message = Message::create([
        'conversation_id' => $conversation->id, 'sender_id' => $sender->id, 'content' => $body,
    ]);

    return new NewMessageMail($recipient, $message->load('sender'));
}

beforeEach(function () {
    $this->recipient = User::factory()->create(['email' => 'ana@example.com']);
});

test('un correo fallido se reintenta con espera creciente y el fallo se apunta al agotar los intentos', function () {
    config(['queue.default' => 'database']);
    Event::listen(MessageSending::class, fn () => throw new RuntimeException('SMTP caido para ana@example.com'));

    expect(MailQueue::dispatch($this->recipient->email, failingMail($this->recipient), 'clave-reintentos'))->toBeTrue();
    expect(DB::table('jobs')->count())->toBe(1);

    // Primer intento: falla y se reprograma con la primera espera, sin apuntar aún el fallo.
    $this->artisan('queue:work', ['--once' => true, '--sleep' => 0])->run();
    $job = DB::table('jobs')->sole();
    $firstWait = $job->available_at - now()->timestamp;
    expect($job->attempts)->toBe(1)
        ->and($firstWait)->toBeGreaterThanOrEqual(55)->toBeLessThanOrEqual(65)
        ->and(EmailFailures::recent())->toBe([]);

    // Segundo intento: espera mayor.
    $this->travel(61)->seconds();
    $this->artisan('queue:work', ['--once' => true, '--sleep' => 0])->run();
    $job = DB::table('jobs')->sole();
    $secondWait = $job->available_at - now()->timestamp;
    expect($job->attempts)->toBe(2)
        ->and($secondWait)->toBeGreaterThan($firstWait)
        ->and(EmailFailures::recent())->toBe([]);

    // Tercer intento: se agotan los reintentos y queda el fallo registrado una sola vez.
    $this->travel(301)->seconds();
    $this->artisan('queue:work', ['--once' => true, '--sleep' => 0])->run();
    expect(DB::table('jobs')->count())->toBe(0);

    $failures = EmailFailures::recent();
    expect($failures)->toHaveCount(1)
        ->and($failures[0]['mailable'])->toBe('NewMessageMail')
        ->and($failures[0]['error'])->toContain('SMTP caido')
        ->and($failures[0]['error'])->not->toContain('ana@example.com');
});

test('con cola síncrona un correo fallido no rompe la acción y deja el fallo registrado una sola vez', function () {
    config(['queue.default' => 'sync']);
    Event::listen(MessageSending::class, fn () => throw new RuntimeException('SMTP caido'));

    expect(MailQueue::dispatch($this->recipient->email, failingMail($this->recipient), 'clave-sync'))->toBeTrue();

    expect(DB::table('jobs')->count())->toBe(0)
        ->and(EmailFailures::recent())->toHaveCount(1)
        ->and(EmailFailures::recent()[0]['mailable'])->toBe('NewMessageMail');
});

test('el trabajo de correo pide tres intentos con esperas crecientes', function () {
    $job = new SendMailJob($this->recipient->email, failingMail($this->recipient), 'clave');

    expect($job->tries)->toBe(3)
        ->and($job->backoff)->toHaveCount(2)
        ->and($job->backoff[1])->toBeGreaterThan($job->backoff[0]);
});

test('si el correo sale bien no se registra ningún fallo', function () {
    Mail::fake();

    expect(MailQueue::dispatch($this->recipient->email, failingMail($this->recipient), 'clave-ok'))->toBeTrue();

    expect(EmailFailures::recent())->toBe([]);
    Mail::assertSent(NewMessageMail::class);
});
