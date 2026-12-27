<?php

use App\Models\User;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Identity\Actions\DeleteAccountAction;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Modules\Vehicle\Models\VehicleTransfer;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    $this->owner = User::factory()->create();
    $this->other = User::factory()->create();
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->owner))->create([
        'plate' => '1234ABC',
        'brand' => 'Seat',
        'model' => 'León',
        'share_history' => true,
    ]);
});

test('el dueño apunta las piezas y medidas con coma decimal y las ve en la ficha', function () {
    actingAs($this->owner)->put(route('vehicles.parts.update', $this->vehicle), [
        'oil_spec' => '5W-30 ESP',
        'oil_liters' => '5,5',
        'filter_oil' => 'MANN W712',
        'filter_air' => 'MANN C25114',
        'filter_cabin' => 'MANN CU22001',
        'filter_fuel' => 'MANN WK820',
        'tire_front' => '205/55 R16 91V',
        'tire_rear' => '205/55 R16 91V',
        'pressure_front' => '2,3',
        'pressure_rear' => '2,1',
        'battery_ah' => '70',
        'battery_cranking_amps' => '640',
        'wipers' => '600/400 mm',
        'notes' => 'Usa aceite sintético',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $parts = $this->vehicle->fresh()->parts;

    expect($parts['oil_spec'])->toBe('5W-30 ESP')
        ->and($parts['oil_liters'])->toEqual(5.5)
        ->and($parts['filter_oil'])->toBe('MANN W712')
        ->and($parts['tire_front'])->toBe('205/55 R16 91V')
        ->and($parts['pressure_front'])->toEqual(2.3)
        ->and($parts['battery_ah'])->toEqual(70)
        ->and($parts['battery_cranking_amps'])->toEqual(640)
        ->and($parts['wipers'])->toBe('600/400 mm')
        ->and($parts['notes'])->toBe('Usa aceite sintético');

    actingAs($this->owner)->get(route('vehicles.show', $this->vehicle))
        ->assertInertia(fn ($page) => $page
            ->where('vehicle.parts.oil_spec', '5W-30 ESP')
            ->where('vehicle.parts.oil_liters', 5.5)
            ->where('vehicle.parts.pressure_front', 2.3));
});

test('guardar todo vacío deja la tarjeta sin datos', function () {
    $this->vehicle->parts = ['oil_spec' => '5W-30'];
    $this->vehicle->save();

    actingAs($this->owner)->put(route('vehicles.parts.update', $this->vehicle), [
        'oil_spec' => '',
        'oil_liters' => '',
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($this->vehicle->fresh()->parts)->toBeNull();
});

test('acepta los límites y el cero', function () {
    actingAs($this->owner)->put(route('vehicles.parts.update', $this->vehicle), [
        'oil_liters' => '30',
        'pressure_front' => '10',
        'pressure_rear' => '0',
        'battery_ah' => '300',
        'battery_cranking_amps' => '2000',
    ])->assertSessionHasNoErrors();

    $parts = $this->vehicle->fresh()->parts;

    expect($parts['oil_liters'])->toEqual(30)
        ->and($parts['pressure_front'])->toEqual(10)
        ->and($parts['pressure_rear'])->toEqual(0)
        ->and($parts['battery_ah'])->toEqual(300)
        ->and($parts['battery_cranking_amps'])->toEqual(2000);
});

test('rechaza valores fuera de rango, no numéricos o demasiado largos', function (string $field, string $value) {
    actingAs($this->owner)->put(route('vehicles.parts.update', $this->vehicle), [$field => $value])
        ->assertSessionHasErrors($field);

    expect($this->vehicle->fresh()->parts)->toBeNull();
})->with([
    'litros por encima' => ['oil_liters', '30,1'],
    'litros negativos' => ['oil_liters', '-1'],
    'litros no numéricos' => ['oil_liters', 'mucho'],
    'presión por encima' => ['pressure_front', '10,1'],
    'presión trasera negativa' => ['pressure_rear', '-0,1'],
    'Ah por encima' => ['battery_ah', '300,1'],
    'arranque por encima' => ['battery_cranking_amps', '2000,1'],
    'especificación larga' => ['oil_spec', str_repeat('a', 121)],
    'filtro largo' => ['filter_oil', str_repeat('a', 101)],
    'neumático largo' => ['tire_front', str_repeat('a', 81)],
    'escobillas largas' => ['wipers', str_repeat('a', 101)],
    'notas largas' => ['notes', str_repeat('a', 1001)],
]);

test('otro usuario no ve ni edita las piezas y medidas', function () {
    $this->vehicle->parts = ['oil_spec' => '5W-30'];
    $this->vehicle->save();

    actingAs($this->other)->get(route('vehicles.show', $this->vehicle))->assertForbidden();
    actingAs($this->other)->put(route('vehicles.parts.update', $this->vehicle), ['oil_spec' => 'Cámbialo'])->assertForbidden();

    expect($this->vehicle->fresh()->parts)->toBe(['oil_spec' => '5W-30']);
});

test('sin sesión no se pueden guardar las piezas y medidas', function () {
    $this->put(route('vehicles.parts.update', $this->vehicle), ['oil_spec' => '5W-30'])
        ->assertRedirect(route('login'));

    expect($this->vehicle->fresh()->parts)->toBeNull();
});

test('las piezas y medidas no salen en el enlace público ni en el club', function () {
    $this->vehicle->parts = [
        'oil_spec' => 'ACEITE-UNICO-5W30',
        'filter_oil' => 'FILTRO-UNICO-W712',
        'tire_front' => 'NEUMATICO-UNICO-205',
        'notes' => 'NOTA-PRIVADA-UNICA',
    ];
    $this->vehicle->save();

    actingAs($this->owner)->get(route('public.vehicles.show', $this->vehicle->qr_token))
        ->assertOk()
        ->assertDontSee('ACEITE-UNICO-5W30')
        ->assertDontSee('FILTRO-UNICO-W712')
        ->assertDontSee('NEUMATICO-UNICO-205')
        ->assertDontSee('NOTA-PRIVADA-UNICA')
        ->assertInertia(fn ($page) => $page->missing('vehicle.parts'));

    VehiclePhoto::factory()->create(['vehicle_id' => $this->vehicle->id, 'category' => 'lateral']);
    actingAs($this->owner)->put(route('club.save', $this->vehicle), ['body' => 'Mi coche'])->assertSessionHasNoErrors();
    $car = ClubCar::sole();

    actingAs($this->other)->get(route('club.show', $car))
        ->assertOk()
        ->assertDontSee('ACEITE-UNICO-5W30')
        ->assertDontSee('NEUMATICO-UNICO-205')
        ->assertDontSee('NOTA-PRIVADA-UNICA')
        ->assertInertia(fn ($page) => $page->missing('car.parts'));

    actingAs($this->other)->get(route('club.index'))
        ->assertOk()
        ->assertDontSee('ACEITE-UNICO-5W30');
});

test('las piezas y medidas pasan al nuevo dueño al transferir el coche', function () {
    $buyer = User::factory()->create();
    $this->vehicle->parts = ['oil_spec' => '5W-30', 'oil_liters' => 5.5];
    $this->vehicle->save();

    actingAs($this->owner)->post(route('vehicles.transfer.store', $this->vehicle), ['include_invoices' => false]);
    $transfer = VehicleTransfer::sole();

    actingAs($buyer)->post(route('transfers.accept', $transfer->token))
        ->assertRedirect(route('vehicles.show', $this->vehicle));

    expect($this->vehicle->fresh()->garage->user_id)->toBe($buyer->id)
        ->and($this->vehicle->fresh()->parts)->toBe(['oil_spec' => '5W-30', 'oil_liters' => 5.5]);
});

test('al borrar la cuenta se borran también las piezas y medidas del coche', function () {
    $this->vehicle->parts = ['oil_spec' => '5W-30'];
    $this->vehicle->save();

    app(DeleteAccountAction::class)->execute($this->owner);

    expect(Vehicle::whereKey($this->vehicle->id)->exists())->toBeFalse();
});
