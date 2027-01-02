<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleMember;
use App\Modules\Vehicle\Models\VehicleTransfer;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Smalot\PdfParser\Parser;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Storage::fake('local');
    $this->travelTo('2026-06-15');
    $this->owner = User::factory()->create(['name' => 'Luis Gómez Ruiz']);
    $this->guest = User::factory()->create(['name' => 'Ana García López']);
    $this->buyer = User::factory()->create(['name' => 'Marta Otro']);
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->owner))->create([
        'current_km' => 50000,
        'share_history' => true,
        'share_issues' => true,
        'share_itv' => true,
    ]);

    VehicleMember::create([
        'vehicle_id' => $this->vehicle->id,
        'user_id' => $this->guest->id,
        'invited_by' => $this->owner->id,
        'token' => Str::random(64),
        'expires_at' => now()->addDays(VehicleMember::DAYS_VALID),
        'accepted_at' => now(),
        'can_view_history' => true,
        'can_view_issues' => true,
        'can_view_alerts' => true,
        'can_view_km' => true,
        'can_add_maintenance' => true,
        'can_update_km' => true,
        'can_add_issues' => true,
    ]);

    actingAs($this->guest)->post(route('shared.vehicles.km.store', $this->vehicle), ['km' => 51000, 'recorded_at' => '2026-06-15'])->assertSessionHasNoErrors();
    actingAs($this->guest)->post(route('shared.vehicles.maintenance.store', $this->vehicle), [
        'type' => 'aceite', 'title' => 'Aceite cambiado por Ana', 'service_date' => '2026-06-14', 'km_at_service' => 50500,
    ])->assertSessionHasNoErrors();
    actingAs($this->guest)->post(route('shared.vehicles.issues.store', $this->vehicle), [
        'title' => 'Ruido al frenar', 'description' => 'Chirrido', 'reported_date' => '2026-06-14', 'km' => 50000,
    ])->assertSessionHasNoErrors();
    $this->vehicle->maintenanceEntries()->create([
        'type' => 'itv', 'title' => 'ITV de Ana', 'service_date' => '2026-06-12', 'km_at_service' => 48000, 'created_by' => $this->guest->id,
    ]);
    actingAs($this->owner)->post(route('maintenance.store', $this->vehicle), [
        'type' => 'frenos', 'title' => 'Pastillas', 'service_date' => '2026-06-10', 'km_at_service' => 49000,
    ])->assertSessionHasNoErrors();
});

test('el dueño ve quién apuntó lo de otros y no lo suyo', function () {
    $response = actingAs($this->owner)->get(route('vehicles.show', $this->vehicle))->assertOk();

    $response->assertInertia(fn ($page) => $page
        ->component('Vehicle/Show')
        ->where('vehicle.maintenance_entries.0.created_by_name', 'Ana G.')
        ->where('vehicle.maintenance_entries.1.created_by_name', 'Ana G.')
        ->where('vehicle.maintenance_entries.2.created_by_name', null)
        ->where('issues.0.created_by_name', 'Ana G.')
        ->where('itvPanel.history.0.created_by_name', 'Ana G.')
        ->where('kmTimeline.readings.0.created_by_name', null)
        ->where('kmTimeline.readings.1.created_by_name', 'Ana G.')
        ->where('kmTimeline.readings.2.created_by_name', 'Ana G.')
        ->where('kmTimeline.readings.3.created_by_name', null)
        ->where('kmTimeline.readings.4.created_by_name', 'Ana G.'));

    actingAs($this->owner)->get(route('maintenance.vehicle.index', $this->vehicle))->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('entries.0.created_by_name', 'Ana G.')
            ->where('entries.1.created_by_name', 'Ana G.')
            ->where('entries.2.created_by_name', null));

    expect($response->getContent())->toContain('Ana G.');
});

test('el invitado ve lo suyo y no lo que apuntó el dueño', function () {
    actingAs($this->guest)->get(route('shared.vehicles.show', $this->vehicle))->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('entries.0.created_by_name', 'Ana G.')
            ->where('entries.1.created_by_name', 'Ana G.')
            ->where('entries.2.created_by_name', null)
            ->where('issues.0.created_by_name', 'Ana G.')
            ->where('kmTimeline.readings.0.created_by_name', null)
            ->where('kmTimeline.readings.1.created_by_name', 'Ana G.')
            ->where('kmTimeline.readings.2.created_by_name', 'Ana G.')
            ->where('kmTimeline.readings.3.created_by_name', null)
            ->where('kmTimeline.readings.4.created_by_name', 'Ana G.'));
});

test('quién apuntó nunca sale en el enlace público, el PDF, la API pública ni el enlace del comprador', function () {
    $public = $this->get(route('public.vehicles.show', $this->vehicle->qr_token))->assertOk();
    $public->assertInertia(fn ($page) => $page
        ->missing('entries.0.created_by_name')
        ->missing('issues.0.created_by_name')
        ->missing('kmReadings.0.created_by_name'));
    expect($public->getContent())->not->toContain('Ana G.');

    $pdf = actingAs($this->owner)->get(route('vehicles.report', $this->vehicle))->assertOk();
    $text = (new Parser)->parseContent($pdf->getContent())->getText();
    expect($text)->not->toContain('Ana G.')->not->toContain('Apuntado por');

    $api = $this->getJson(route('api.vehicles.show', $this->vehicle->qr_token))->assertOk();
    expect($api->getContent())->not->toContain('Ana G.')
        ->and($api->getContent())->not->toContain('created_by');

    actingAs($this->owner)->post(route('vehicles.transfer.store', $this->vehicle), ['include_invoices' => false, 'show_open_issues' => true]);
    $transfer = VehicleTransfer::sole();

    $buyerPage = actingAs($this->buyer)->get(route('transfers.show', $transfer->token))->assertOk();
    $buyerPage->assertInertia(fn ($page) => $page
        ->where('openIssues.0.title', 'Ruido al frenar')
        ->missing('openIssues.0.created_by_name'));
    expect($buyerPage->getContent())->not->toContain('Ana G.');
});
