<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->payload = [
        'plate' => '1234ABC',
        'brand' => 'Seat',
        'model' => 'León',
        'year' => 2020,
        'fuel_type' => 'gasolina',
        'current_km' => 50000,
    ];
    $this->storeWithEngine = fn (array $overrides = []) => actingAs($this->user)->post(route('vehicles.store'), [
        ...$this->payload,
        'fuel_type' => 'diesel',
        'power_hp' => 150,
        'engine_cc' => 1968,
        'emissions_co2' => 125,
        'data_origin' => [
            'brand' => 'usuario',
            'model' => 'usuario',
            'year' => 'usuario',
            'fuel_type' => 'catalogo',
            'power_hp' => 'catalogo',
            'engine_cc' => 'catalogo',
            'emissions_co2' => 'catalogo',
        ],
        ...$overrides,
    ]);
});

test('al dar de alta con un motor del catálogo se guarda de dónde sale cada dato', function () {
    ($this->storeWithEngine)()->assertSessionHasNoErrors();

    $vehicle = Vehicle::sole();

    expect($vehicle->fuel_type->value)->toBe('diesel')
        ->and($vehicle->specs->power_hp)->toBe(150)
        ->and($vehicle->data_origin)->toBe([
            'brand' => 'usuario',
            'model' => 'usuario',
            'year' => 'usuario',
            'fuel_type' => 'catalogo',
            'power_hp' => 'catalogo',
            'engine_cc' => 'catalogo',
            'emissions_co2' => 'catalogo',
        ]);
});

test('un dato vacío no guarda origen y lo no marcado cuenta como del usuario', function () {
    actingAs($this->user)->post(route('vehicles.store'), [
        ...$this->payload,
        'power_hp' => 150,
        'engine_cc' => '',
        'emissions_co2' => null,
        'data_origin' => [
            'fuel_type' => 'catalogo',
            'power_hp' => 'catalogo',
            'engine_cc' => 'catalogo',
            'emissions_co2' => 'catalogo',
        ],
    ])->assertSessionHasNoErrors();

    expect(Vehicle::sole()->data_origin)->toBe([
        'brand' => 'usuario',
        'model' => 'usuario',
        'year' => 'usuario',
        'fuel_type' => 'catalogo',
        'power_hp' => 'catalogo',
    ]);
});

test('si el usuario corrige un dato del catálogo pasa a ser suyo', function () {
    ($this->storeWithEngine)()->assertSessionHasNoErrors();
    $vehicle = Vehicle::sole();

    actingAs($this->user)->put(route('vehicles.update', $vehicle), [
        ...$this->payload,
        'garage_id' => $vehicle->garage_id,
        'fuel_type' => 'diesel',
        'power_hp' => 160,
        'engine_cc' => 1968,
        'emissions_co2' => 125,
        'data_origin' => [
            'brand' => 'usuario',
            'model' => 'usuario',
            'year' => 'usuario',
            'fuel_type' => 'catalogo',
            'power_hp' => 'usuario',
            'engine_cc' => 'catalogo',
            'emissions_co2' => 'catalogo',
        ],
    ])->assertSessionHasNoErrors();

    $vehicle->refresh()->load('specs');

    expect($vehicle->specs->power_hp)->toBe(160)
        ->and($vehicle->data_origin['power_hp'])->toBe('usuario')
        ->and($vehicle->data_origin['engine_cc'])->toBe('catalogo')
        ->and($vehicle->data_origin['fuel_type'])->toBe('catalogo');
});

test('si cambia un dato del catálogo sin decir su origen, pasa a usuario', function () {
    ($this->storeWithEngine)()->assertSessionHasNoErrors();
    $vehicle = Vehicle::sole();

    actingAs($this->user)->put(route('vehicles.update', $vehicle), [
        ...$this->payload,
        'garage_id' => $vehicle->garage_id,
        'fuel_type' => 'diesel',
        'power_hp' => 160,
        'engine_cc' => 1968,
        'emissions_co2' => 125,
    ])->assertSessionHasNoErrors();

    expect($vehicle->refresh()->data_origin['power_hp'])->toBe('usuario')
        ->and($vehicle->data_origin['engine_cc'])->toBe('catalogo');
});

test('en edición, elegir otro motor cambia los datos del catálogo', function () {
    ($this->storeWithEngine)()->assertSessionHasNoErrors();
    $vehicle = Vehicle::sole();

    actingAs($this->user)->put(route('vehicles.update', $vehicle), [
        ...$this->payload,
        'garage_id' => $vehicle->garage_id,
        'fuel_type' => 'hibrido',
        'power_hp' => 204,
        'engine_cc' => 1984,
        'emissions_co2' => 110,
        'data_origin' => [
            'brand' => 'usuario',
            'model' => 'usuario',
            'year' => 'usuario',
            'fuel_type' => 'catalogo',
            'power_hp' => 'catalogo',
            'engine_cc' => 'catalogo',
            'emissions_co2' => 'catalogo',
        ],
    ])->assertSessionHasNoErrors();

    $vehicle->refresh()->load('specs');

    expect($vehicle->fuel_type->value)->toBe('hibrido')
        ->and($vehicle->specs->power_hp)->toBe(204)
        ->and($vehicle->specs->engine_cc)->toBe(1984)
        ->and($vehicle->emissions_co2)->toBe(110)
        ->and($vehicle->data_origin['power_hp'])->toBe('catalogo');
});

test('un coche anterior sin origen se trata como del usuario y otro motor no pisa sus datos', function () {
    $garage = Garage::factory()->create(['user_id' => $this->user->id]);
    $vehicle = Vehicle::factory()->create([
        'garage_id' => $garage->id,
        'brand' => 'Seat',
        'model' => 'León',
        'year' => 2020,
        'fuel_type' => 'gasolina',
        'emissions_co2' => null,
    ]);
    $vehicle->specs()->create(['power_hp' => 150, 'engine_cc' => null]);

    actingAs($this->user)->put(route('vehicles.update', $vehicle), [
        ...$this->payload,
        'garage_id' => $garage->id,
        'fuel_type' => 'diesel',
        'power_hp' => 190,
        'engine_cc' => 1984,
        'emissions_co2' => 130,
        'data_origin' => [
            'brand' => 'catalogo',
            'model' => 'catalogo',
            'year' => 'catalogo',
            'fuel_type' => 'catalogo',
            'power_hp' => 'catalogo',
            'engine_cc' => 'catalogo',
            'emissions_co2' => 'catalogo',
        ],
    ])->assertSessionHasNoErrors();

    $vehicle->refresh()->load('specs');

    expect($vehicle->brand)->toBe('Seat')
        ->and($vehicle->model)->toBe('León')
        ->and($vehicle->year)->toBe(2020)
        ->and($vehicle->fuel_type->value)->toBe('gasolina')
        ->and($vehicle->specs->power_hp)->toBe(150)
        ->and($vehicle->specs->engine_cc)->toBe(1984)
        ->and($vehicle->emissions_co2)->toBe(130)
        ->and($vehicle->data_origin)->toBe([
            'brand' => 'usuario',
            'model' => 'usuario',
            'year' => 'usuario',
            'fuel_type' => 'usuario',
            'power_hp' => 'usuario',
            'engine_cc' => 'catalogo',
            'emissions_co2' => 'catalogo',
        ]);
});

test('rechaza orígenes con campos o valores que no están en la lista', function (array $origin, string $key) {
    actingAs($this->user)->post(route('vehicles.store'), [
        ...$this->payload,
        'power_hp' => 150,
        'data_origin' => $origin,
    ])->assertSessionHasErrors($key);

    expect(Vehicle::count())->toBe(0);
})->with([
    'valor inventado' => [['power_hp' => 'inventado'], 'data_origin.power_hp'],
    'campo no permitido' => [['color' => 'usuario'], 'data_origin'],
    'valor que no es texto' => [['power_hp' => ['catalogo']], 'data_origin.power_hp'],
    'lista en vez de objeto' => [['catalogo'], 'data_origin'],
]);

test('no guarda una edición con un origen no permitido', function () {
    $garage = Garage::factory()->create(['user_id' => $this->user->id]);
    $vehicle = Vehicle::factory()->create([
        'garage_id' => $garage->id,
        'brand' => 'Seat',
        'model' => 'León',
        'fuel_type' => 'gasolina',
    ]);

    actingAs($this->user)->put(route('vehicles.update', $vehicle), [
        ...$this->payload,
        'garage_id' => $garage->id,
        'fuel_type' => 'diesel',
        'data_origin' => ['fuel_type' => 'taller'],
    ])->assertSessionHasErrors('data_origin.fuel_type');

    expect($vehicle->fresh()->fuel_type->value)->toBe('gasolina')
        ->and($vehicle->fresh()->data_origin)->toBeNull();
});

test('admite los orígenes reservados para papeles y matrícula', function () {
    actingAs($this->user)->post(route('vehicles.store'), [
        ...$this->payload,
        'fuel_type' => 'diesel',
        'data_origin' => [
            'fuel_type' => 'papeles',
            'year' => 'matricula',
        ],
    ])->assertSessionHasNoErrors();

    expect(Vehicle::sole()->data_origin)->toBe([
        'brand' => 'usuario',
        'model' => 'usuario',
        'year' => 'matricula',
        'fuel_type' => 'papeles',
    ]);
});

test('la ficha conoce el origen de los datos y el enlace público no lo expone', function () {
    ($this->storeWithEngine)()->assertSessionHasNoErrors();
    $vehicle = Vehicle::sole();

    actingAs($this->user)->get(route('vehicles.show', $vehicle))->assertInertia(fn ($page) => $page
        ->where('vehicle.data_origin.power_hp', 'catalogo')
        ->where('vehicle.data_origin.brand', 'usuario'));

    $this->get(route('vehicles.edit', $vehicle))->assertInertia(fn ($page) => $page
        ->where('vehicle.data_origin.fuel_type', 'catalogo'));

    $this->get(route('public.vehicles.show', $vehicle->qr_token))->assertInertia(fn ($page) => $page
        ->has('vehicle')
        ->missing('vehicle.data_origin'));
});
