<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create(['current_km' => 90000, 'share_history' => true]);
    $this->vehicle->maintenanceEntries()->create([
        'type' => 'frenos', 'title' => 'Pastillas', 'service_date' => '2025-01-01', 'km_at_service' => 70000, 'cost' => 150,
    ]);
});

test('el enlace resume qué respalda el historial', function () {
    $this->get(route('public.vehicles.show', $this->vehicle->qr_token))->assertInertia(fn ($page) => $page
        ->where('summary.entries', 1)
        ->where('summary.with_invoice', 0)
        ->where('summary.km_consistent', true)
        ->has('kmReadings', 2, fn ($reading) => $reading->hasAll(['date', 'km', 'consistent'])));

    $this->vehicle->update(['share_history' => false]);

    $this->get(route('public.vehicles.show', $this->vehicle->qr_token))->assertInertia(fn ($page) => $page
        ->where('summary', null)
        ->has('kmReadings', 0)
        ->has('entries', 0));
});

test('el dueño descarga el informe en PDF y el QR, y nadie más', function () {
    $pdf = actingAs($this->user)->get(route('vehicles.report', $this->vehicle))->assertOk();
    expect($pdf->headers->get('content-type'))->toBe('application/pdf')
        ->and($pdf->getContent())->toStartWith('%PDF');

    $this->get(route('vehicles.share.qr', $this->vehicle))->assertOk()->assertSee('<svg', false);

    actingAs(User::factory()->create());
    $this->get(route('vehicles.report', $this->vehicle))->assertForbidden();
    $this->get(route('vehicles.share.qr', $this->vehicle))->assertForbidden();
});

test('sin sesión, la zona privada lleva al inicio de sesión', function (string $route) {
    $this->get(route($route, $this->vehicle))->assertRedirect(route('login'));
})->with(['vehicles.index', 'vehicles.create', 'vehicles.show', 'mobile.vehicles.show', 'expenses.index', 'data-export.index']);
