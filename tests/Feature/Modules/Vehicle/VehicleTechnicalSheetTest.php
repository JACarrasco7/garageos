<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\SharePermissions;
use Illuminate\Support\Str;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->other = User::factory()->create();
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->owner))->create([
        'plate' => '1234ABC',
        'vin' => 'WVWZZZ1KZAW000001',
    ]);
});

test('el dueño guarda la ficha técnica y se ve en el detalle del coche', function () {
    actingAs($this->owner)
        ->put(route('vehicles.specs.update', $this->vehicle), [
            'technical_variant' => '1.9 TDI',
            'engine_code' => 'BKC',
            'engine_cc' => 1896,
            'cylinders' => 4,
            'power_hp' => 105,
            'fiscal_power' => '12,89',
            'torque_nm' => 250,
            'transmission' => 'manual',
            'drive' => 'fwd',
            'gears' => 5,
            'doors' => 5,
            'seats' => 5,
            'homologation_code' => 'e9*2001/116*0051*00',
            'kerb_weight' => 1325,
            'gross_weight' => 1840,
            'axle_weight_front' => 950,
            'axle_weight_rear' => 900,
            'trailer_weight_unbraked' => 650,
            'trailer_weight_braked' => 1400,
            'length_mm' => 4204,
            'width_mm' => 1759,
            'height_mm' => 1479,
            'wheelbase_mm' => 2578,
            'front_track_mm' => 1541,
            'rear_track_mm' => 1514,
            'tire_size_standard' => '205/55 R16 91V',
            'tire_size_alternate' => '225/45 R17 91Y',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $specs = $this->vehicle->fresh()->specs;

    expect($specs->technical_variant)->toBe('1.9 TDI')
        ->and($specs->engine_code)->toBe('BKC')
        ->and($specs->engine_cc)->toBe(1896)
        ->and($specs->cylinders)->toBe(4)
        ->and($specs->power_hp)->toBe(105)
        ->and($specs->fiscal_power)->toBe('12.89')
        ->and($specs->gears)->toBe(5)
        ->and($specs->kerb_weight)->toBe(1325)
        ->and($specs->gross_weight)->toBe(1840)
        ->and($specs->axle_weight_front)->toBe(950)
        ->and($specs->trailer_weight_braked)->toBe(1400)
        ->and($specs->wheelbase_mm)->toBe(2578)
        ->and($specs->tire_size_alternate)->toBe('225/45 R17 91Y')
        ->and($specs->homologation_code)->toBe('e9*2001/116*0051*00');

    actingAs($this->owner)->get(route('vehicles.show', $this->vehicle))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Vehicle/Show')
            ->where('vehicle.specs.kerb_weight', 1325)
            ->where('vehicle.specs.tire_size_standard', '205/55 R16 91V'));
});

test('otro usuario no puede editar la ficha técnica', function () {
    actingAs($this->other)
        ->put(route('vehicles.specs.update', $this->vehicle), ['kerb_weight' => 1325])
        ->assertForbidden();

    expect($this->vehicle->fresh()->specs)->toBeNull();
});

test('sin sesión no se puede editar la ficha técnica', function () {
    $this->put(route('vehicles.specs.update', $this->vehicle), ['kerb_weight' => 1325])
        ->assertRedirect(route('login'));

    expect($this->vehicle->fresh()->specs)->toBeNull();
});

test('la ficha técnica valida los rangos', function (array $payload, string $field) {
    actingAs($this->owner)
        ->put(route('vehicles.specs.update', $this->vehicle), $payload)
        ->assertSessionHasErrors($field);

    expect($this->vehicle->fresh()->specs)->toBeNull();
})->with([
    'tara negativa' => [['kerb_weight' => -1], 'kerb_weight'],
    'tara enorme' => [['kerb_weight' => 60000], 'kerb_weight'],
    'cilindros cero' => [['cylinders' => 0], 'cylinders'],
    'cilindros excesivos' => [['cylinders' => 20], 'cylinders'],
    'puertas de más' => [['doors' => 9], 'doors'],
    'marchas de más' => [['gears' => 11], 'gears'],
    'potencia fiscal excesiva' => [['fiscal_power' => 150], 'fiscal_power'],
    'largo enorme' => [['length_mm' => 12000], 'length_mm'],
    'neumático demasiado largo' => [['tire_size_standard' => str_repeat('x', 121)], 'tire_size_standard'],
    'cambio desconocido' => [['transmission' => 'doble embrague'], 'transmission'],
    'tracción desconocida' => [['drive' => 'lateral'], 'drive'],
]);

test('la ficha técnica devuelve los errores con los nombres en español', function () {
    actingAs($this->owner)
        ->put(route('vehicles.specs.update', $this->vehicle), ['power_hp' => 4000, 'doors' => 9])
        ->assertSessionHasErrors([
            'power_hp' => 'La potencia no puede ser mayor que 3000.',
            'doors' => 'El número de puertas no puede ser mayor que 6.',
        ]);
});

test('vaciar un campo lo borra', function () {
    $this->vehicle->specs()->create(['kerb_weight' => 1325, 'engine_code' => 'BKC']);

    actingAs($this->owner)
        ->put(route('vehicles.specs.update', $this->vehicle), [
            'kerb_weight' => '',
            'engine_code' => '',
        ])
        ->assertSessionHasNoErrors();

    $specs = $this->vehicle->fresh()->specs;

    expect($specs->kerb_weight)->toBeNull()
        ->and($specs->engine_code)->toBeNull();
});

test('el alta guarda los datos técnicos que devuelve la consulta de matrícula', function () {
    actingAs($this->owner)->post(route('vehicles.store'), [
        'plate' => '5678DEF',
        'brand' => 'Volkswagen',
        'model' => 'Golf',
        'year' => 2006,
        'fuel_type' => 'diesel',
        'current_km' => 200000,
        'engine_cc' => 1896,
        'power_hp' => 105,
        'fiscal_power' => '12.89',
        'doors' => 5,
        'seats' => 5,
        'technical_variant' => '1.9 TDI',
        'engine_code' => 'BKC',
        'cylinders' => 4,
        'kerb_weight' => 1325,
        'gross_weight' => 1840,
        'tire_size_standard' => '205/55 R16 91V',
    ])->assertSessionHasNoErrors();

    $specs = Vehicle::where('plate', '5678DEF')->sole()->specs;

    expect($specs->kerb_weight)->toBe(1325)
        ->and($specs->gross_weight)->toBe(1840)
        ->and($specs->fiscal_power)->toBe('12.89')
        ->and($specs->engine_code)->toBe('BKC')
        ->and($specs->cylinders)->toBe(4)
        ->and($specs->tire_size_standard)->toBe('205/55 R16 91V');
});

test('el enlace público de venta no muestra los campos nuevos ni el bastidor', function () {
    $this->vehicle->specs()->create([
        'engine_cc' => 1896,
        'power_hp' => 105,
        'technical_variant' => '1.9 TDI',
        'engine_code' => 'BKC',
        'cylinders' => 4,
        'fiscal_power' => 12.89,
        'kerb_weight' => 1325,
        'gross_weight' => 1840,
        'tire_size_standard' => '205/55 R16 91V',
        'length_mm' => 4204,
        'gears' => 5,
        'homologation_code' => 'e9*2001/116*0051*00',
    ]);

    $link = $this->vehicle->shareLinks()->create([
        'name' => 'Para un comprador',
        'token' => Str::random(64),
        ...SharePermissions::toColumns(SharePermissions::LINK_PRESETS['comprador'], false),
    ]);

    actingAs($this->owner)
        ->get(route('public.vehicles.show', $link->token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Vehicle/Public')
            ->where('vehicle.engine_cc', 1896)
            ->missing('vehicle.vin')
            ->missing('vehicle.technical_variant')
            ->missing('vehicle.engine_code')
            ->missing('vehicle.cylinders')
            ->missing('vehicle.fiscal_power')
            ->missing('vehicle.kerb_weight')
            ->missing('vehicle.gross_weight')
            ->missing('vehicle.tire_size_standard')
            ->missing('vehicle.length_mm')
            ->missing('vehicle.gears')
            ->missing('vehicle.homologation_code'));
});
