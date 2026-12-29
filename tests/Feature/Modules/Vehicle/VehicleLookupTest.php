<?php

use App\Models\User;
use App\Modules\Vehicle\Services\NullVehicleDataLookup;
use App\Modules\Vehicle\Services\VehicleDataLookup;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\actingAs;

class FakeVehicleDataLookup implements VehicleDataLookup
{
    public ?string $plate = null;

    public ?string $vin = null;

    public function lookup(?string $plate, ?string $vin): ?array
    {
        $this->plate = $plate;
        $this->vin = $vin;

        return [
            'brand' => 'Seat',
            'model' => 'León',
            'year' => 2019,
            'fuel_type' => 'diesel',
            'engine_cc' => 1968,
            'power_hp' => 150,
            'emissions_co2' => 120,
            'color' => 'Rojo',
            'campo_raro' => 'no debe salir',
        ];
    }
}

test('por defecto no hay proveedor de consulta de datos', function () {
    expect(config('services.vehicle_lookup.driver'))->toBe('null')
        ->and(app(VehicleDataLookup::class))->toBeInstanceOf(NullVehicleDataLookup::class);

    $user = User::factory()->create();

    actingAs($user)
        ->post(route('vehicles.lookup'), ['plate' => '1234ABC'])
        ->assertNotFound();

    actingAs($user)->get(route('vehicles.create'))
        ->assertInertia(fn ($page) => $page->where('lookupEnabled', false));
});

test('la ruta de consulta pide sesión y tiene límite de intentos', function () {
    $middleware = Route::getRoutes()->getByName('vehicles.lookup')->gatherMiddleware();

    expect($middleware)->toContain('auth')
        ->and($middleware)->toContain('throttle:10,1');

    $this->post(route('vehicles.lookup'), ['plate' => '1234ABC'])->assertRedirect(route('login'));
});

test('con un proveedor configurado rellena los datos por matrícula o por bastidor', function () {
    $fake = new FakeVehicleDataLookup;
    $this->app->instance(VehicleDataLookup::class, $fake);
    $user = User::factory()->create();

    actingAs($user)->get(route('vehicles.create'))
        ->assertInertia(fn ($page) => $page->where('lookupEnabled', true));

    actingAs($user)
        ->post(route('vehicles.lookup'), ['plate' => '1234 bcd'])
        ->assertOk()
        ->assertJsonPath('brand', 'Seat')
        ->assertJsonPath('model', 'León')
        ->assertJsonPath('year', 2019)
        ->assertJsonPath('fuel_type', 'diesel')
        ->assertJsonPath('engine_cc', 1968)
        ->assertJsonPath('power_hp', 150)
        ->assertJsonPath('emissions_co2', 120)
        ->assertJsonMissingPath('color')
        ->assertJsonMissingPath('campo_raro');

    expect($fake->plate)->toBe('1234BCD')
        ->and($fake->vin)->toBeNull();

    actingAs($user)
        ->post(route('vehicles.lookup'), ['vin' => 'wvwzzz1kzaw000001'])
        ->assertOk()
        ->assertJsonPath('brand', 'Seat');

    expect($fake->plate)->toBeNull()
        ->and($fake->vin)->toBe('WVWZZZ1KZAW000001');
});

test('la consulta valida matrícula o bastidor', function (array $payload, string $field) {
    $fake = new FakeVehicleDataLookup;
    $this->app->instance(VehicleDataLookup::class, $fake);
    $user = User::factory()->create();

    actingAs($user)
        ->post(route('vehicles.lookup'), $payload)
        ->assertSessionHasErrors($field);

    expect($fake->plate)->toBeNull()->and($fake->vin)->toBeNull();
})->with([
    'sin matrícula ni bastidor' => [[], 'plate'],
    'bastidor con I' => [['vin' => 'WVWZZZ1KZAW00000I'], 'vin'],
    'bastidor con O' => [['vin' => 'WVWZZZ1KZAW00000O'], 'vin'],
    'bastidor con Q' => [['vin' => 'WVWZZZ1KZAW00000Q'], 'vin'],
    'bastidor corto' => [['vin' => 'WVWZZZ1KZ'], 'vin'],
]);
