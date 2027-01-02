<?php

use App\Models\User;
use App\Modules\VehicleImport\Models\VehicleImportOffer;
use App\Modules\VehicleImport\Models\VehicleImportRequest;

use function Pest\Laravel\get;

beforeEach(function () {
    $this->provider = User::factory()->create(['name' => 'Importadores Norte']);
    $this->requester = User::factory()->create();
    $this->importRequest = VehicleImportRequest::factory()->create([
        'user_id' => $this->requester->id,
        'brand' => 'Audi',
        'model' => 'A4',
        'status' => 'open',
    ]);
});

test('S17: la pagina publica del importador ensena su nombre y sus ofertas aceptadas', function () {
    $accepted = VehicleImportOffer::factory()->create([
        'vehicle_import_request_id' => $this->importRequest->id,
        'user_id' => $this->provider->id,
        'status' => 'accepted',
    ]);
    VehicleImportOffer::factory()->create([
        'vehicle_import_request_id' => $this->importRequest->id,
        'user_id' => $this->provider->id,
        'status' => 'pending',
    ]);

    get(route('vehicle-import.portfolio.show', $this->provider))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('VehicleImport/Public/Portfolio')
            ->where('provider.id', $this->provider->id)
            ->where('provider.name', 'Importadores Norte')
            ->has('offers.data', 1)
            ->where('offers.data.0.id', $accepted->id)
            ->where('offers.data.0.request.brand', 'Audi')
            ->where('offers.data.0.request.model', 'A4'));
});

test('S17: la pagina publica del importador no mezcla ofertas de otro proveedor', function () {
    $other = User::factory()->create(['name' => 'Otro Proveedor']);
    VehicleImportOffer::factory()->create([
        'vehicle_import_request_id' => $this->importRequest->id,
        'user_id' => $other->id,
        'status' => 'accepted',
    ]);

    get(route('vehicle-import.portfolio.show', $this->provider))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('provider.name', 'Importadores Norte')
            ->has('offers.data', 0));

    get(route('vehicle-import.portfolio.show', $other))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('provider.name', 'Otro Proveedor')
            ->has('offers.data', 1));
});

test('S17: un importador que no existe da 404 en su pagina publica', function () {
    get('/vehicle-import/portfolio/999999')->assertNotFound();
});
