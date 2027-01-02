<?php

use App\Http\Middleware\PreventDuplicateSubmission;
use App\Models\IdempotencyRecord;
use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->garage = Garage::factory()->create(['user_id' => $this->user->id]);
    $this->vehicle = Vehicle::factory()->create(['garage_id' => $this->garage->id, 'current_km' => 10000]);
});

test('reenviar el mismo alta de coche no lo duplica', function () {
    $data = [
        'garage_id' => $this->garage->id,
        'plate' => '1234ABC',
        'brand' => 'Seat',
        'model' => 'León',
        'year' => 2020,
        'fuel_type' => 'gasolina',
        'current_km' => 50000,
        '_idempotency_key' => 'alta-coche-1',
    ];

    $first = actingAs($this->user)->post(route('vehicles.store'), $data);
    $second = actingAs($this->user)->post(route('vehicles.store'), $data);

    $first->assertRedirect();
    $second->assertRedirect($first->headers->get('Location'));
    expect(Vehicle::where('plate', '1234ABC')->count())->toBe(1);
});

test('con otra clave se puede dar de alta otro coche igual mas tarde', function () {
    $data = [
        'garage_id' => $this->garage->id,
        'brand' => 'Seat',
        'model' => 'León',
        'year' => 2020,
        'fuel_type' => 'gasolina',
        'current_km' => 50000,
    ];

    actingAs($this->user)->post(route('vehicles.store'), [...$data, 'plate' => '1111AAA', '_idempotency_key' => 'k1'])->assertRedirect();
    actingAs($this->user)->post(route('vehicles.store'), [...$data, 'plate' => '2222BBB', '_idempotency_key' => 'k2'])->assertRedirect();

    expect(Vehicle::whereIn('plate', ['1111AAA', '2222BBB'])->count())->toBe(2);
});

test('reenviar el mismo gasto no lo duplica', function () {
    $data = [
        'category' => 'combustible',
        'amount' => 60,
        'spent_at' => now()->toDateString(),
        '_idempotency_key' => 'gasto-1',
    ];

    $first = actingAs($this->user)->post(route('expenses.store', $this->vehicle), $data);
    $second = actingAs($this->user)->post(route('expenses.store', $this->vehicle), $data);

    $first->assertRedirect();
    $second->assertRedirect($first->headers->get('Location'));
    expect($this->vehicle->expenses()->count())->toBe(1);
});

test('reenviar el mismo trabajo de mantenimiento no lo duplica', function () {
    $data = [
        'type' => 'aceite',
        'title' => 'Cambio de aceite',
        'km_at_service' => 10500,
        'service_date' => now()->toDateString(),
        '_idempotency_key' => 'trabajo-1',
    ];

    $first = actingAs($this->user)->post(route('maintenance.store', $this->vehicle), $data);
    $second = actingAs($this->user)->post(route('maintenance.store', $this->vehicle), $data);

    $first->assertRedirect();
    $second->assertRedirect($first->headers->get('Location'));
    expect(MaintenanceEntry::where('vehicle_id', $this->vehicle->id)->count())->toBe(1);
});

test('mientras el primer envio esta en marcha, el segundo no guarda nada', function () {
    $key = 'gasto-a-la-vez';
    $lockKey = 'idempotency:'.$this->user->id.':'.hash('sha256', $key).':lock';
    Cache::put($lockKey, true, 30);

    actingAs($this->user)->post(route('expenses.store', $this->vehicle), [
        'category' => 'combustible', 'amount' => 60, 'spent_at' => now()->toDateString(), '_idempotency_key' => $key,
    ])->assertRedirect();

    expect($this->vehicle->expenses()->count())->toBe(0);
});

test('con peticion JSON, si el mismo identificador esta bloqueado responde 409 y no guarda', function () {
    $key = 'gasto-bloqueado';
    Cache::put('idempotency:'.$this->user->id.':'.hash('sha256', $key).':lock', true, 30);

    actingAs($this->user)->postJson(route('expenses.store', $this->vehicle), [
        'category' => 'combustible', 'amount' => 60, 'spent_at' => now()->toDateString(), '_idempotency_key' => $key,
    ])->assertStatus(409)->assertJsonPath('message', 'Ya se está guardando. Espera un momento.');

    expect($this->vehicle->expenses()->count())->toBe(0);
});

test('las tres rutas responden a una peticion JSON con codigo de error y sin guardar', function () {
    $bad = [
        [route('vehicles.km.store', $this->vehicle), ['km' => 0, 'recorded_at' => '2099-01-01'], 'km'],
        [route('expenses.store', $this->vehicle), ['category' => 'combustible', 'amount' => -1, 'spent_at' => '2099-01-01'], 'amount'],
        [route('maintenance.store', $this->vehicle), ['type' => 'aceite', 'title' => '', 'km_at_service' => -5, 'service_date' => '2099-01-01'], 'title'],
    ];

    foreach ($bad as [$url, $payload, $field]) {
        $response = actingAs($this->user)->postJson($url, [...$payload, '_idempotency_key' => 'malo-'.$field]);

        $response->assertStatus(422)->assertJsonValidationErrors($field);
        expect($response->headers->get('Location'))->toBeNull();
    }

    actingAs($this->user)->postJson(route('vehicles.km.store', $this->vehicle), [
        'km' => 120000, 'recorded_at' => now()->toDateString(), '_idempotency_key' => 'aviso-km',
    ])->assertStatus(422)->assertJsonValidationErrors('km');

    expect($this->vehicle->kmHistory()->where('km', 120000)->count())->toBe(0)
        ->and($this->vehicle->expenses()->count())->toBe(0)
        ->and($this->vehicle->maintenanceEntries()->count())->toBe(0);
});

test('una cuenta sin verificar recibe 403 JSON en las tres rutas y no guarda nada', function () {
    $unverified = User::factory()->unverified()->create();
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($unverified))->create(['current_km' => 1000]);

    actingAs($unverified)->postJson(route('vehicles.km.store', $vehicle), [
        'km' => 1100, 'recorded_at' => now()->toDateString(), '_idempotency_key' => 'sin-verificar-km',
    ])->assertForbidden();

    actingAs($unverified)->postJson(route('expenses.store', $vehicle), [
        'category' => 'combustible', 'amount' => 60, 'spent_at' => now()->toDateString(), '_idempotency_key' => 'sin-verificar-gasto',
    ])->assertForbidden();

    actingAs($unverified)->postJson(route('maintenance.store', $vehicle), [
        'type' => 'aceite', 'title' => 'Aceite', 'km_at_service' => 1100,
        'service_date' => now()->toDateString(), '_idempotency_key' => 'sin-verificar-trabajo',
    ])->assertForbidden();

    expect($vehicle->kmHistory()->where('km', 1100)->count())->toBe(0)
        ->and($vehicle->expenses()->count())->toBe(0)
        ->and($vehicle->maintenanceEntries()->count())->toBe(0);
});

test('una redireccion con aviso de error o errores en sesion no se memoriza y en JSON devuelve codigo de error', function () {
    Route::middleware(['web', PreventDuplicateSubmission::class])
        ->post('/_prueba/idempotencia', function (Request $request) {
            return match ($request->input('resultado')) {
                'error' => back()->with('error', 'La cuenta está suspendida.'),
                'errores' => back()->withErrors(['km' => 'Has puesto demasiados km. ¿Es correcto?']),
                default => back()->with('success', 'Guardado.'),
            };
        });

    actingAs($this->user)->postJson('/_prueba/idempotencia', [
        '_idempotency_key' => 'con-aviso', 'resultado' => 'error',
    ])->assertStatus(400)->assertJsonPath('message', 'La cuenta está suspendida.');

    actingAs($this->user)->postJson('/_prueba/idempotencia', [
        '_idempotency_key' => 'con-errores', 'resultado' => 'errores',
    ])->assertStatus(422)->assertJsonPath('errors.km.0', 'Has puesto demasiados km. ¿Es correcto?');

    actingAs($this->user)->postJson('/_prueba/idempotencia', [
        '_idempotency_key' => 'con-aviso', 'resultado' => 'bien',
    ])->assertStatus(302)->assertSessionHas('success', 'Guardado.');

    actingAs($this->user)->postJson('/_prueba/idempotencia', [
        '_idempotency_key' => 'con-errores', 'resultado' => 'bien',
    ])->assertStatus(302)->assertSessionHas('success', 'Guardado.');
});

test('un envio rechazado no se memoriza: se puede corregir y guardar', function () {
    $bad = ['category' => 'combustible', 'amount' => 60, 'spent_at' => '2099-01-01', '_idempotency_key' => 'gasto-malo'];

    actingAs($this->user)->post(route('expenses.store', $this->vehicle), $bad)->assertSessionHasErrors('spent_at');
    expect($this->vehicle->expenses()->count())->toBe(0);

    actingAs($this->user)->post(route('expenses.store', $this->vehicle), [
        ...$bad, 'spent_at' => now()->toDateString(),
    ])->assertSessionHasNoErrors();

    expect($this->vehicle->expenses()->count())->toBe(1);
});

test('la clave de un gasto se recuerda aunque se vacie la cache: no duplica al cabo del tiempo', function () {
    $data = [
        'category' => 'combustible',
        'amount' => 60,
        'spent_at' => now()->toDateString(),
        '_idempotency_key' => 'gasto-tardio',
    ];

    actingAs($this->user)->post(route('expenses.store', $this->vehicle), $data)->assertSessionHasNoErrors();
    Cache::flush();

    actingAs($this->user)->post(route('expenses.store', $this->vehicle), $data)
        ->assertSessionHas('success', 'Ya estaba guardado. No se ha repetido.');

    expect($this->vehicle->expenses()->count())->toBe(1);
});

test('mismo identificador dos veces en kilometros deja una sola lectura', function () {
    $data = ['km' => 10200, 'recorded_at' => now()->toDateString(), '_idempotency_key' => 'km-1'];

    $first = actingAs($this->user)->post(route('vehicles.km.store', $this->vehicle), $data);
    Cache::flush();
    $second = actingAs($this->user)->post(route('vehicles.km.store', $this->vehicle), $data);

    $first->assertRedirect();
    $second->assertRedirect($first->headers->get('Location'));
    expect($this->vehicle->kmHistory()->where('km', 10200)->count())->toBe(1);
});

test('la misma clave de otro usuario no choca con la del primero', function () {
    $other = User::factory()->create();
    $otherVehicle = Vehicle::factory()->for(Garage::factory()->for($other))->create(['current_km' => 5000]);

    actingAs($this->user)->post(route('expenses.store', $this->vehicle), [
        'category' => 'combustible', 'amount' => 60, 'spent_at' => now()->toDateString(), '_idempotency_key' => 'compartida',
    ])->assertSessionHasNoErrors();

    actingAs($other)->post(route('expenses.store', $otherVehicle), [
        'category' => 'combustible', 'amount' => 40, 'spent_at' => now()->toDateString(), '_idempotency_key' => 'compartida',
    ])->assertSessionHasNoErrors()->assertSessionHas('success', 'Gasto guardado.');

    expect($this->vehicle->expenses()->count())->toBe(1)
        ->and($otherVehicle->expenses()->count())->toBe(1);
});

test('sin permiso responde 403 y no guarda ni recuerda la clave', function () {
    $other = User::factory()->create();
    $key = 'ajena';

    actingAs($other)->post(route('expenses.store', $this->vehicle), [
        'category' => 'combustible', 'amount' => 60, 'spent_at' => now()->toDateString(), '_idempotency_key' => $key,
    ])->assertForbidden();

    actingAs($other)->post(route('vehicles.km.store', $this->vehicle), [
        'km' => 10500, 'recorded_at' => now()->toDateString(), '_idempotency_key' => $key,
    ])->assertForbidden();

    actingAs($other)->post(route('maintenance.store', $this->vehicle), [
        'type' => 'aceite', 'title' => 'Aceite', 'km_at_service' => 10500,
        'service_date' => now()->toDateString(), '_idempotency_key' => $key,
    ])->assertForbidden();

    expect($this->vehicle->expenses()->count())->toBe(0)
        ->and($this->vehicle->kmHistory()->where('km', 10500)->count())->toBe(0)
        ->and($this->vehicle->maintenanceEntries()->count())->toBe(0)
        ->and(IdempotencyRecord::count())->toBe(0);

    $ownVehicle = Vehicle::factory()->for(Garage::factory()->for($other))->create(['current_km' => 5000]);

    actingAs($other)->post(route('expenses.store', $ownVehicle), [
        'category' => 'combustible', 'amount' => 60, 'spent_at' => now()->toDateString(), '_idempotency_key' => $key,
    ])->assertSessionHasNoErrors();

    expect($ownVehicle->expenses()->count())->toBe(1);
});
