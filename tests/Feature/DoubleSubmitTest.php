<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Support\Facades\Cache;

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

test('un envio rechazado no se memoriza: se puede corregir y guardar', function () {
    $bad = ['category' => 'combustible', 'amount' => 60, 'spent_at' => '2099-01-01', '_idempotency_key' => 'gasto-malo'];

    actingAs($this->user)->post(route('expenses.store', $this->vehicle), $bad)->assertSessionHasErrors('spent_at');
    expect($this->vehicle->expenses()->count())->toBe(0);

    actingAs($this->user)->post(route('expenses.store', $this->vehicle), [
        ...$bad, 'spent_at' => now()->toDateString(),
    ])->assertSessionHasNoErrors();

    expect($this->vehicle->expenses()->count())->toBe(1);
});
