<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleTransfer;
use App\Support\SecurityLog;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->securityEvents = [];

    $channel = Mockery::mock();
    $channel->shouldReceive('info')->andReturnUsing(function (string $message, array $context = []) {
        $this->securityEvents[] = ['message' => $message, 'context' => $context];
    });

    Log::shouldReceive('channel')->with('seguridad')->andReturn($channel);
});

test('el canal de seguridad es un fichero diario que se guarda 30 días', function () {
    $channel = config('logging.channels.seguridad');

    expect($channel['driver'])->toBe('daily')
        ->and($channel['path'])->toBe(storage_path('logs/seguridad.log'))
        ->and($channel['days'])->toBe(30);
});

test('registra entrada fallida con id de usuario, IP y fecha sin correo ni contraseña', function () {
    $user = User::factory()->create(['email' => 'ana@example.test']);

    $this->post('/login', ['email' => $user->email, 'password' => 'secreto-malo'])
        ->assertSessionHasErrors('email');

    expect($this->securityEvents)->toHaveCount(1);

    $event = $this->securityEvents[0];
    $logged = json_encode($event);

    expect($event['message'])->toBe(SecurityLog::LOGIN_FAILED)
        ->and($event['context']['user_id'])->toBe($user->id)
        ->and($event['context']['ip'])->toBe('127.0.0.1')
        ->and($event['context']['at'])->not->toBeEmpty()
        ->and($logged)->not->toContain('ana@example.test')
        ->and($logged)->not->toContain('secreto-malo');
});

test('registra entrada fallida sin id de usuario si el correo no existe', function () {
    $this->post('/login', ['email' => 'nadie@example.test', 'password' => 'secreto-malo'])
        ->assertSessionHasErrors('email');

    expect($this->securityEvents)->toHaveCount(1)
        ->and($this->securityEvents[0]['message'])->toBe(SecurityLog::LOGIN_FAILED)
        ->and($this->securityEvents[0]['context']['user_id'])->toBeNull();
});

test('registra el bloqueo por demasiados intentos fallidos', function () {
    $user = User::factory()->create();

    for ($intento = 0; $intento < 5; $intento++) {
        $this->post('/login', ['email' => $user->email, 'password' => 'secreto-malo']);
    }

    $this->securityEvents = [];

    $this->post('/login', ['email' => $user->email, 'password' => 'secreto-malo'])
        ->assertSessionHasErrors('email');

    expect($this->securityEvents)->toHaveCount(1)
        ->and($this->securityEvents[0]['message'])->toBe(SecurityLog::LOGIN_LOCKED)
        ->and($this->securityEvents[0]['context']['user_id'])->toBe($user->id)
        ->and($this->securityEvents[0]['context']['ip'])->toBe('127.0.0.1');
});

test('registra el cambio de contraseña desde ajustes', function () {
    $user = User::factory()->create();

    actingAs($user)
        ->from('/profile')
        ->put('/password', [
            'current_password' => 'password',
            'password' => 'nueva-password',
            'password_confirmation' => 'nueva-password',
        ])
        ->assertSessionHasNoErrors();

    expect($this->securityEvents)->toHaveCount(1)
        ->and($this->securityEvents[0]['message'])->toBe(SecurityLog::PASSWORD_CHANGED)
        ->and($this->securityEvents[0]['context']['user_id'])->toBe($user->id);
});

test('registra la recuperación de contraseña por correo', function () {
    Notification::fake();

    $user = User::factory()->create();
    $this->post('/forgot-password', ['email' => $user->email]);

    $token = null;
    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
        $token = $notification->token;

        return true;
    });

    $this->securityEvents = [];

    $this->post('/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'nueva-password',
        'password_confirmation' => 'nueva-password',
    ])->assertSessionHasNoErrors();

    expect($this->securityEvents)->toHaveCount(1)
        ->and($this->securityEvents[0]['message'])->toBe(SecurityLog::PASSWORD_RESET)
        ->and($this->securityEvents[0]['context']['user_id'])->toBe($user->id);
});

test('registra la cuenta borrada con el id del usuario eliminado', function () {
    Storage::fake('local');
    Storage::fake('public');

    $user = User::factory()->create();

    actingAs($user)
        ->delete(route('account.delete'), ['current_password' => 'password'])
        ->assertRedirect('/');

    expect($this->securityEvents)->toHaveCount(1)
        ->and($this->securityEvents[0]['message'])->toBe(SecurityLog::ACCOUNT_DELETED)
        ->and($this->securityEvents[0]['context']['user_id'])->toBe($user->id);
});

test('registra el traspaso de coche aceptado', function () {
    Storage::fake('local');

    $seller = User::factory()->create();
    $buyer = User::factory()->create();
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($seller))->create();

    $transfer = VehicleTransfer::create([
        'vehicle_id' => $vehicle->id,
        'from_user_id' => $seller->id,
        'token' => Str::random(64),
        'include_invoices' => false,
        'expires_at' => now()->addDays(VehicleTransfer::DAYS_VALID),
    ]);

    actingAs($buyer)
        ->post(route('transfers.accept', $transfer->token))
        ->assertRedirect(route('vehicles.show', $vehicle));

    expect($this->securityEvents)->toHaveCount(1)
        ->and($this->securityEvents[0]['message'])->toBe(SecurityLog::VEHICLE_TRANSFER_ACCEPTED)
        ->and($this->securityEvents[0]['context']['user_id'])->toBe($buyer->id)
        ->and($this->securityEvents[0]['context']['ip'])->toBe('127.0.0.1');
});
