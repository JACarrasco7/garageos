<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\ServicePack;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleShareLink;
use App\Modules\Vehicle\Models\VehicleSpec;
use App\Modules\Vehicle\Support\SharePermissions;
use Illuminate\Support\Str;

use function Pest\Laravel\getJson;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->garage = Garage::factory()->create(['user_id' => $this->user->id]);
});

test('api returns vehicle data by qr token', function () {
    $vehicle = Vehicle::factory()->create(['garage_id' => $this->garage->id]);

    $response = getJson(route('api.vehicles.show', $vehicle->qr_token));

    $response->assertStatus(200)
        ->assertJsonPath('plate', SharePermissions::maskPlate((string) $vehicle->plate))
        ->assertJsonPath('brand', $vehicle->brand)
        ->assertJsonPath('model', $vehicle->model);
});

test('api returns service pack with affiliate links', function () {
    $vehicle = Vehicle::factory()->create(['garage_id' => $this->garage->id]);

    ServicePack::create([
        'maintenance_type' => 'aceite',
        'name' => 'Cambio de aceite básico',
        'items' => [
            ['name' => 'Aceite de motor 5W30', 'reference' => '5L', 'price' => 45.00],
        ],
    ]);

    $response = getJson(route('api.vehicles.service-pack', [$vehicle->qr_token, 'aceite']));

    $response->assertStatus(200)
        ->assertJsonPath('pack.name', 'Cambio de aceite básico')
        ->assertJsonPath('affiliate_links.0.affiliate_url', fn ($url) => str_contains($url, 'autodoc.es'));
});

test('la api pública no enseña km, ficha ni historial si el dueño no comparte', function () {
    $vehicle = Vehicle::factory()->create([
        'garage_id' => $this->garage->id,
        'plate' => '1234ABC',
        'vin' => 'WVWZZZ1KZAW000001',
        'share_history' => false,
        'share_itv' => false,
        'current_km' => 50000,
    ]);
    VehicleSpec::create([
        'vehicle_id' => $vehicle->id,
        'engine_cc' => 1600,
        'power_hp' => 120,
        'technical_variant' => 'dato interno',
    ]);
    $vehicle->documents()->create([
        'type' => 'itv', 'title' => 'ITV 2025', 'file_path' => 'documents/itv.pdf',
        'file_size' => 3, 'mime_type' => 'application/pdf',
        'document_date' => '2025-06-01', 'expiry_date' => '2026-06-01',
    ]);
    $vehicle->maintenanceEntries()->create([
        'type' => 'aceite', 'title' => 'Cambio de aceite', 'service_date' => '2025-01-01',
        'km_at_service' => 45000, 'cost' => 100,
    ]);

    $data = getJson(route('api.vehicles.show', $vehicle->qr_token))->assertOk()->json();

    expect($data['plate'])->toBe(SharePermissions::maskPlate('1234ABC'))
        ->and($data)->not->toHaveKey('current_km')
        ->and($data)->not->toHaveKey('itv')
        ->and($data['specs']['engine_cc'])->toBe(1600)
        ->and($data['specs'])->not->toHaveKey('technical_variant')
        ->and($data['documents'])->toBeEmpty()
        ->and($data['maintenance'])->toBeEmpty();
});

test('la api pública no enseña la ITV si el dueño no la comparte', function () {
    $vehicle = Vehicle::factory()->create([
        'garage_id' => $this->garage->id,
        'share_history' => true,
        'share_itv' => false,
    ]);
    $vehicle->documents()->create([
        'type' => 'itv', 'title' => 'ITV 2025', 'file_path' => 'documents/itv.pdf',
        'file_size' => 3, 'mime_type' => 'application/pdf',
        'document_date' => '2025-06-01', 'expiry_date' => '2026-06-01',
    ]);

    $data = getJson(route('api.vehicles.show', $vehicle->qr_token))->assertOk()->json();

    expect($data['documents'])->toBeEmpty()
        ->and($data)->not->toHaveKey('itv');

    $vehicle->update(['share_itv' => true]);

    getJson(route('api.vehicles.show', $vehicle->qr_token))
        ->assertOk()
        ->assertJsonPath('itv.next_date', '2026-06-01');
});

test('la api pública de un enlace respeta sus permisos', function () {
    $vehicle = Vehicle::factory()->create([
        'garage_id' => $this->garage->id,
        'plate' => '1234ABC',
        'vin' => 'WVWZZZ1KZAW000001',
        'share_history' => true,
        'current_km' => 50000,
    ]);
    $vehicle->maintenanceEntries()->create([
        'type' => 'aceite', 'title' => 'Cambio de aceite', 'service_date' => '2025-01-01',
        'km_at_service' => 45000, 'cost' => 100,
    ]);
    $link = VehicleShareLink::create([
        'vehicle_id' => $vehicle->id,
        'name' => 'Comprador',
        'token' => Str::random(64),
        'can_view_history' => true,
        'can_view_photos' => false,
        'can_view_invoices' => false,
        'can_view_documents' => false,
        'can_view_expenses' => false,
        'can_view_private' => false,
        'can_view_issues' => false,
        'can_view_alerts' => false,
        'can_view_km' => false,
    ]);

    $data = getJson(route('api.vehicles.show', $link->token))->assertOk()->json();

    expect($data['plate'])->toBe(SharePermissions::maskPlate('1234ABC'))
        ->and($data)->not->toHaveKey('current_km')
        ->and($data)->not->toHaveKey('vin')
        ->and($data['maintenance'][0])->not->toHaveKey('km_at_service');
});

test('la api pública rechaza enlaces revocados', function () {
    $vehicle = Vehicle::factory()->create(['garage_id' => $this->garage->id]);
    $link = VehicleShareLink::create([
        'vehicle_id' => $vehicle->id,
        'name' => 'Comprador',
        'token' => Str::random(64),
        'revoked_at' => now(),
    ]);

    getJson(route('api.vehicles.show', $link->token))->assertNotFound();
    getJson(route('api.vehicles.service-pack', [$link->token, 'aceite']))->assertNotFound();
});

test('las rutas públicas de coche tienen límite de peticiones', function () {
    config(['limits.public_vehicle.per_minute' => 1]);

    $vehicle = Vehicle::factory()->create(['garage_id' => $this->garage->id]);

    getJson(route('api.vehicles.show', $vehicle->qr_token))->assertOk();
    getJson(route('api.vehicles.show', $vehicle->qr_token))->assertStatus(429);
});

test('el catálogo de marcas, modelos y motores tiene un tope holgado configurable', function () {
    config(['limits.vehicle_catalog.per_minute' => 1]);

    getJson('/api/vehicles/brands')->assertOk();
    getJson('/api/vehicles/brands')->assertStatus(429);

    cache()->flush();
    getJson('/api/vehicles/engines?brand=seat&model=ibiza')->assertOk();
    getJson('/api/vehicles/engines?brand=seat&model=ibiza')->assertStatus(429);

    cache()->flush();
    getJson('/api/vehicles/models/seat')->assertOk();
    getJson('/api/vehicles/models/seat')->assertStatus(429);
});

test('el catálogo aguanta encadenar todas las marcas y sus modelos', function () {
    $marcas = getJson('/api/vehicles/brands')->assertOk()->json('*.name');

    expect(config('limits.vehicle_catalog.per_minute'))->toBeGreaterThanOrEqual(count($marcas) * 2);

    foreach ($marcas as $marca) {
        getJson('/api/vehicles/models/'.rawurlencode($marca))->assertOk();
    }
});

test('la consulta por bastidor mantiene el límite estricto', function () {
    config(['limits.vehicle_api.per_minute' => 1, 'limits.vehicle_catalog.per_minute' => 100]);

    getJson('/api/vehicles/decode-vin/123')->assertStatus(400);
    getJson('/api/vehicles/decode-vin/123')->assertStatus(429);

    getJson('/api/vehicles/brands')->assertOk();
});
