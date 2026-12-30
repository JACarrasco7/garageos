<?php

use App\Models\User;
use App\Modules\Vehicle\Services\ApiVehiculoLookup;
use App\Modules\Vehicle\Services\NullVehicleDataLookup;
use App\Modules\Vehicle\Services\VehicleDataLookup;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Http::preventStrayRequests();
    config([
        'services.vehicle_lookup.driver' => null,
        'services.vehicle_lookup.apivehiculo.api_key' => 'clave-prueba',
        'services.vehicle_lookup.apivehiculo.daily_limit_per_user' => 5,
        'services.vehicle_lookup.apivehiculo.daily_limit' => 30,
    ]);
    $this->user = User::factory()->create();
});

function lookupQuery(Request $request): array
{
    parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

    return $query;
}

function lookupOk(array $data): array
{
    return ['code' => 200, 'message' => 'ok', 'data' => $data];
}

test('con clave es el proveedor por defecto y VEHICLE_LOOKUP_DRIVER sigue mandando', function () {
    expect(app(VehicleDataLookup::class))->toBeInstanceOf(ApiVehiculoLookup::class);

    config(['services.vehicle_lookup.driver' => 'null']);
    $this->app->forgetInstance(VehicleDataLookup::class);

    expect(app(VehicleDataLookup::class))->toBeInstanceOf(NullVehicleDataLookup::class);
});

test('sin clave no hay proveedor y la ruta responde que no está disponible', function () {
    config(['services.vehicle_lookup.apivehiculo.api_key' => null]);

    expect(app(VehicleDataLookup::class))->toBeInstanceOf(NullVehicleDataLookup::class);

    actingAs($this->user)
        ->post(route('vehicles.lookup'), ['plate' => '1234ABC'])
        ->assertNotFound()
        ->assertJsonPath('message', 'La consulta de datos no está disponible.');

    actingAs($this->user)->get(route('vehicles.create'))
        ->assertInertia(fn ($page) => $page->where('lookupEnabled', false));
});

test('mapea la respuesta de ApiVehiculo y nunca devuelve el bastidor ni otros datos', function () {
    Http::fake([
        'https://api.apivehiculo.com/v1/vehicles/lookup*' => Http::response(lookupOk([
            'brand' => 'VOLKSWAGEN',
            'model' => 'GOLF',
            'version' => '2.0 TDI',
            'vin' => 'WVWZZZ1KZAW000001',
            'firstRegistrationDate' => '2019-05-17',
            'fuelType' => 'Diesel',
            'powerHP' => '150',
            'displacementCcm' => '1968',
            'co2' => '120',
            'gearboxType' => 'Manual',
            'engineCode' => 'XYZ',
            'color' => 'Rojo',
        ]), 200),
    ]);

    actingAs($this->user)
        ->post(route('vehicles.lookup'), ['plate' => '1234 bcd'])
        ->assertOk()
        ->assertExactJson([
            'brand' => 'Volkswagen',
            'model' => 'Golf',
            'registration_date' => '2019-05-17',
            'year' => 2019,
            'fuel_type' => 'diesel',
            'power_hp' => 150,
            'engine_cc' => 1968,
            'emissions_co2' => 120,
            'transmission' => 'manual',
        ]);

    Http::assertSent(function (Request $request) {
        $query = lookupQuery($request);

        return $request->method() === 'GET'
            && $request->hasHeader('Authorization', 'Bearer clave-prueba')
            && ($query['plate'] ?? null) === '1234BCD'
            && ($query['country'] ?? null) === 'ES'
            && ! array_key_exists('vin', $query);
    });
});

test('consulta por bastidor sin matrícula ni país y tampoco lo devuelve', function () {
    Http::fake([
        '*' => Http::response(lookupOk([
            'brand' => 'SEAT',
            'model' => 'LEON',
            'vin' => 'WVWZZZ1KZAW000001',
        ]), 200),
    ]);

    actingAs($this->user)
        ->post(route('vehicles.lookup'), ['vin' => 'wvwzzz1kzaw000001'])
        ->assertOk()
        ->assertExactJson(['brand' => 'Seat', 'model' => 'Leon'])
        ->assertJsonMissingPath('vin');

    Http::assertSent(function (Request $request) {
        $query = lookupQuery($request);

        return ($query['vin'] ?? null) === 'WVWZZZ1KZAW000001'
            && ! array_key_exists('plate', $query)
            && ! array_key_exists('country', $query);
    });
});

test('si hay matrícula y bastidor usa la matrícula', function () {
    Http::fake(['*' => Http::response(lookupOk(['brand' => 'Volkswagen']), 200)]);

    actingAs($this->user)
        ->post(route('vehicles.lookup'), ['plate' => '1234BCD', 'vin' => 'WVWZZZ1KZAW000001'])
        ->assertOk();

    Http::assertSent(function (Request $request) {
        $query = lookupQuery($request);

        return ($query['plate'] ?? null) === '1234BCD' && ! array_key_exists('vin', $query);
    });
});

test('mapea el combustible de ApiVehiculo', function (?string $apiFuel, ?string $expected) {
    Http::fake([
        '*' => Http::response(lookupOk([
            'brand' => 'Volkswagen',
            'model' => 'Golf',
            'firstRegistrationDate' => '2020-01-01',
            'fuelType' => $apiFuel,
        ]), 200),
    ]);

    $response = actingAs($this->user)
        ->post(route('vehicles.lookup'), ['plate' => '1234BCD'])
        ->assertOk();

    if ($expected === null) {
        $response->assertJsonMissingPath('fuel_type');
    } else {
        $response->assertJsonPath('fuel_type', $expected);
    }
})->with([
    'gasolina' => ['Gasoline', 'gasolina'],
    'diésel' => ['Diesel', 'diesel'],
    'híbrido' => ['Hybrid', 'hibrido'],
    'híbrido enchufable' => ['Plug-in Hybrid', 'hibrido'],
    'gasolina con eléctrico' => ['Gasoline + Electric', 'hibrido'],
    'diésel con eléctrico' => ['Diesel + Electric', 'hibrido'],
    'eléctrico' => ['Electric', 'electrico'],
    'glp' => ['LPG', 'glp'],
    'gasolina con glp' => ['Gasoline + LPG', 'glp'],
    'otro conocido' => ['CNG', 'otro'],
    'vacío' => ['', null],
    'ausente' => [null, null],
]);

test('mapea el cambio de ApiVehiculo', function (?string $gearbox, ?string $expected) {
    Http::fake([
        '*' => Http::response(lookupOk([
            'brand' => 'Volkswagen',
            'model' => 'Golf',
            'firstRegistrationDate' => '2020-01-01',
            'gearboxType' => $gearbox,
        ]), 200),
    ]);

    $response = actingAs($this->user)
        ->post(route('vehicles.lookup'), ['plate' => '1234BCD'])
        ->assertOk();

    if ($expected === null) {
        $response->assertJsonMissingPath('transmission');
    } else {
        $response->assertJsonPath('transmission', $expected);
    }
})->with([
    'manual' => ['Manual', 'manual'],
    'automático' => ['Automatic', 'automatico'],
    'secuencial' => ['Sequential', 'automatico'],
    'manual automatizado' => ['Automated Manual', 'automatico'],
    'cvt' => ['CVT', 'cvt'],
    'desconocido I' => ['I', null],
    'vacío' => ['', null],
]);

test('omite los campos que faltan o vienen vacíos', function () {
    Http::fake([
        '*' => Http::response(lookupOk([
            'brand' => '',
            'model' => null,
            'firstRegistrationDate' => '2019-13-40',
            'powerHP' => '',
            'displacementCcm' => 'muchos',
            'co2' => '0',
        ]), 200),
    ]);

    actingAs($this->user)
        ->post(route('vehicles.lookup'), ['plate' => '1234BCD'])
        ->assertOk()
        ->assertExactJson(['emissions_co2' => 0]);
});

test('un 404 no consume consultas y se guarda un día en caché', function () {
    Http::fake(['*' => Http::response(['code' => 404, 'message' => 'No encontrado'], 404)]);

    foreach (['1111AAA', '2222BBB', '3333CCC', '4444DDD', '5555EEE', '6666FFF'] as $plate) {
        actingAs($this->user)
            ->post(route('vehicles.lookup'), ['plate' => $plate])
            ->assertNotFound()
            ->assertJsonPath('message', 'No hemos encontrado datos para ese coche.');
    }

    actingAs($this->user)
        ->post(route('vehicles.lookup'), ['plate' => '1111AAA'])
        ->assertNotFound();

    Http::assertSentCount(6);
});

test('la segunda consulta de la misma matrícula sale de caché y no gasta cuota', function () {
    config(['services.vehicle_lookup.apivehiculo.daily_limit_per_user' => 2]);
    Http::fake(['*' => Http::response(lookupOk(['brand' => 'Volkswagen']), 200)]);

    actingAs($this->user)->post(route('vehicles.lookup'), ['plate' => '1111AAA'])->assertOk();
    actingAs($this->user)->post(route('vehicles.lookup'), ['plate' => '1111AAA'])->assertOk();
    actingAs($this->user)->post(route('vehicles.lookup'), ['plate' => '1111AAA'])->assertOk();
    actingAs($this->user)->post(route('vehicles.lookup'), ['plate' => '2222BBB'])->assertOk();

    actingAs($this->user)
        ->post(route('vehicles.lookup'), ['plate' => '3333CCC'])
        ->assertStatus(429)
        ->assertJsonPath('message', 'Has agotado tus consultas de datos de hoy. Puedes rellenar los datos a mano.');

    Http::assertSentCount(2);
});

test('el tope diario por usuario es configurable y no afecta a otros usuarios', function () {
    config(['services.vehicle_lookup.apivehiculo.daily_limit_per_user' => 1]);
    Http::fake(['*' => Http::response(lookupOk(['brand' => 'Volkswagen']), 200)]);

    actingAs($this->user)->post(route('vehicles.lookup'), ['plate' => '1111AAA'])->assertOk();

    actingAs($this->user)
        ->post(route('vehicles.lookup'), ['plate' => '2222BBB'])
        ->assertStatus(429)
        ->assertJsonPath('message', 'Has agotado tus consultas de datos de hoy. Puedes rellenar los datos a mano.');

    $other = User::factory()->create();
    actingAs($other)->post(route('vehicles.lookup'), ['plate' => '3333CCC'])->assertOk();

    Http::assertSentCount(2);
});

test('el tope diario total es configurable', function () {
    config(['services.vehicle_lookup.apivehiculo.daily_limit' => 2]);
    Http::fake(['*' => Http::response(lookupOk(['brand' => 'Volkswagen']), 200)]);

    actingAs($this->user)->post(route('vehicles.lookup'), ['plate' => '1111AAA'])->assertOk();
    actingAs($this->user)->post(route('vehicles.lookup'), ['plate' => '2222BBB'])->assertOk();

    actingAs($this->user)
        ->post(route('vehicles.lookup'), ['plate' => '3333CCC'])
        ->assertStatus(429)
        ->assertJsonPath('message', 'Hoy se han agotado las consultas de datos de vehículos. Puedes rellenar los datos a mano.');

    Http::assertSentCount(2);
});

test('un 429 del proveedor da un mensaje claro y no se cachea', function () {
    Http::fake(['*' => Http::response(['code' => 429], 429)]);

    actingAs($this->user)
        ->post(route('vehicles.lookup'), ['plate' => '1234BCD'])
        ->assertStatus(429)
        ->assertJsonPath('message', 'El servicio de datos de vehículos no tiene consultas disponibles ahora mismo. Rellena los datos a mano o inténtalo más tarde.');

    actingAs($this->user)
        ->post(route('vehicles.lookup'), ['plate' => '1234BCD'])
        ->assertStatus(429);

    Http::assertSentCount(2);
});

test('un 500 del proveedor da un mensaje en español y no se cachea', function () {
    Http::fake(['*' => Http::response(['code' => 500], 500)]);

    actingAs($this->user)
        ->post(route('vehicles.lookup'), ['plate' => '1234BCD'])
        ->assertStatus(502)
        ->assertJsonPath('message', 'No hemos podido consultar los datos del coche. Rellena los datos a mano o inténtalo más tarde.');

    actingAs($this->user)
        ->post(route('vehicles.lookup'), ['plate' => '1234BCD'])
        ->assertStatus(502);

    Http::assertSentCount(2);
});

test('un tiempo de espera agotado da un mensaje en español y no se cachea', function () {
    $calls = 0;
    Http::fake(function () use (&$calls) {
        $calls++;
        throw new ConnectionException('cURL error 28: Operation timed out');
    });

    actingAs($this->user)
        ->post(route('vehicles.lookup'), ['plate' => '1234BCD'])
        ->assertStatus(502)
        ->assertJsonPath('message', 'No hemos podido consultar los datos del coche. Rellena los datos a mano o inténtalo más tarde.');

    actingAs($this->user)
        ->post(route('vehicles.lookup'), ['plate' => '1234BCD'])
        ->assertStatus(502);

    expect($calls)->toBe(2);
});

test('si el proveedor rechaza la clave avisa en el log sin matrícula, bastidor ni clave', function () {
    Log::spy();
    Http::fake(['*' => Http::response(['code' => 401], 401)]);

    actingAs($this->user)
        ->post(route('vehicles.lookup'), ['plate' => '1234BCD'])
        ->assertStatus(502)
        ->assertJsonPath('message', 'El servicio de datos de vehículos no está disponible ahora mismo. Rellena los datos a mano.');

    Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context) {
        $logged = json_encode([$message, $context]);

        return ! str_contains($logged, '1234BCD')
            && ! str_contains($logged, 'clave-prueba');
    });
});
