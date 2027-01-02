<?php

use App\Jobs\SendMailJob;
use App\Mail\TestMail;
use App\Modules\Documents\Support\DocumentAiAlert;
use App\Notifications\OfferReceivedNotification;
use App\Notifications\TemporaryPlateExpiringNotification;
use App\Notifications\TransportUpdateNotification;
use App\Support\EmailFailures;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;

test('el envio de correo tiene un tiempo maximo de espera configurado', function () {
    $timeout = config('mail.mailers.smtp.timeout');

    expect($timeout)->not->toBeNull()
        ->and((int) $timeout)->toBeGreaterThan(0)
        ->and((int) $timeout)->toBeLessThan((new SendMailJob('ana@example.com', new TestMail, 'clave'))->timeout);
});

test('correo:probar envia un correo de prueba y termina bien', function () {
    Mail::fake();

    $this->artisan('correo:probar', ['email' => 'prueba@example.com'])
        ->expectsOutputToContain('Correo de prueba enviado a prueba@example.com')
        ->assertSuccessful();

    Mail::assertSent(TestMail::class, fn (TestMail $mail) => $mail->hasTo('prueba@example.com'));
});

test('correo:probar devuelve error si el correo falla y no enseña la contraseña', function () {
    config(['mail.mailers.smtp.password' => 'secreto-smtp-123']);
    Event::listen(MessageSending::class, fn () => throw new RuntimeException('Connection could not be established with host smtp.example.com password=secreto-smtp-123'));

    $exit = Artisan::call('correo:probar', ['email' => 'prueba@example.com']);
    $output = Artisan::output();

    expect($exit)->toBe(1)
        ->and($output)->toContain('No se ha podido enviar el correo de prueba')
        ->and($output)->toContain('Connection could not be established')
        ->and($output)->not->toContain('secreto-smtp-123')
        ->and(EmailFailures::recent())->toHaveCount(1)
        ->and(EmailFailures::recent()[0]['error'])->not->toContain('secreto-smtp-123');
});

test('correo:probar rechaza un correo que no es valido', function () {
    Mail::fake();

    $this->artisan('correo:probar', ['email' => 'no-es-un-correo'])->assertFailed();

    Mail::assertNothingSent();
});

test('el aviso interno del lector de documentos va en cola', function () {
    config([
        'queue.default' => 'database',
        'services.document_ai.admin_email' => 'admin@garageos.test',
    ]);
    Mail::fake();

    app(DocumentAiAlert::class)->noFreeModels();

    expect(DB::table('jobs')->count())->toBe(1)
        ->and(EmailFailures::recent())->toBe([]);
    Mail::assertNothingSent();
});

test('las notificaciones con correo van en cola con reintentos, espera y fallo registrado', function (string $class) {
    $reflection = new ReflectionClass($class);
    $defaults = $reflection->getDefaultProperties();

    expect(is_subclass_of($class, ShouldQueue::class))->toBeTrue("{$class} no va en cola")
        ->and($defaults['tries'] ?? 0)->toBeGreaterThan(0)
        ->and($defaults['backoff'] ?? [])->not->toBeEmpty()
        ->and($defaults['timeout'] ?? 0)->toBeGreaterThan(0);

    $notification = $reflection->newInstanceWithoutConstructor();
    $notification->failed(new RuntimeException('SMTP caido'));

    expect(array_column(EmailFailures::recent(10), 'mailable'))->toContain(class_basename($class));
})->with([
    TransportUpdateNotification::class,
    TemporaryPlateExpiringNotification::class,
    OfferReceivedNotification::class,
]);

test('los botones de reenviar correo se desactivan mientras envian', function () {
    $verify = file_get_contents(resource_path('js/Pages/Auth/VerifyEmail.vue'));
    $profile = file_get_contents(resource_path('js/Pages/Profile/Partials/UpdateProfileInformationForm.vue'));

    expect($verify)->toContain(':disabled="form.processing"')
        ->and($verify)->toContain('Enviando')
        ->and($profile)->toContain(':disabled="resendingVerification"')
        ->and($profile)->toContain('onFinish');
});
