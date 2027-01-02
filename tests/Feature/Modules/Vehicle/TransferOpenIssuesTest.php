<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleTransfer;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Storage::fake('local');
    $this->seller = User::factory()->create(['name' => 'Luis Gómez Ruiz']);
    $this->buyer = User::factory()->create();
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->seller))->create(['current_km' => 50000]);

    Storage::disk('local')->put('issues/vieja/foto.jpg', 'foto');
    $this->open = $this->vehicle->issues()->create([
        'title' => 'Ruido al frenar',
        'description' => 'Nota personal del vendedor',
        'reported_date' => '2026-06-01',
        'km' => 49000,
        'photo_path' => 'issues/vieja/foto.jpg',
        'created_by' => $this->seller->id,
    ]);
    $this->closed = $this->vehicle->issues()->create([
        'title' => 'Luz fundida',
        'description' => 'Ya arreglada',
        'reported_date' => '2026-05-01',
        'km' => 48000,
        'closed_at' => '2026-05-10',
    ]);
});

test('si el vendedor marca enseñar las averías, el comprador las ve antes de aceptar y pasan sin fotos ni notas', function () {
    actingAs($this->seller)
        ->post(route('vehicles.transfer.store', $this->vehicle), ['include_invoices' => false, 'show_open_issues' => true])
        ->assertSessionHasNoErrors();

    $transfer = VehicleTransfer::sole();

    expect($transfer->show_open_issues)->toBeTrue();

    $buyerPage = actingAs($this->buyer)->get(route('transfers.show', $transfer->token))->assertOk();
    $buyerPage->assertInertia(fn ($page) => $page
        ->component('Vehicle/Transfer')
        ->where('showOpenIssues', true)
        ->where('openIssues.0.title', 'Ruido al frenar')
        ->where('openIssues.0.reported_date', '2026-06-01')
        ->where('openIssues.0.km', 49000)
        ->missing('openIssues.0.description')
        ->missing('openIssues.0.created_by_name'));
    expect($buyerPage->getContent())->not->toContain('Nota personal del vendedor');

    actingAs($this->buyer)->post(route('transfers.accept', $transfer->token))->assertRedirect(route('vehicles.show', $this->vehicle));

    $this->open->refresh();

    expect($this->open->title)->toBe('Ruido al frenar')
        ->and($this->open->description)->toBeNull()
        ->and($this->open->photo_path)->toBeNull()
        ->and($this->open->created_by)->toBeNull()
        ->and($this->closed->fresh())->toBeNull();
    Storage::disk('local')->assertMissing('issues/vieja/foto.jpg');

    actingAs($this->buyer)->get(route('vehicles.show', $this->vehicle))->assertInertia(fn ($page) => $page
        ->where('issues.0.created_by_name', null)
        ->where('issues.0.description', null));
});

test('si el vendedor no marca la casilla, las averías se borran y la página no revela cuántas había', function () {
    actingAs($this->seller)
        ->post(route('vehicles.transfer.store', $this->vehicle), ['include_invoices' => false])
        ->assertSessionHasNoErrors();

    $transfer = VehicleTransfer::sole();

    expect($transfer->show_open_issues)->toBeFalse();

    actingAs($this->buyer)->get(route('transfers.show', $transfer->token))->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Vehicle/Transfer')
            ->where('showOpenIssues', false)
            ->where('openIssues', []));

    actingAs($this->buyer)->post(route('transfers.accept', $transfer->token))->assertRedirect(route('vehicles.show', $this->vehicle));

    expect($this->vehicle->issues()->count())->toBe(0);
    Storage::disk('local')->assertMissing('issues/vieja/foto.jpg');

    $transferPage = file_get_contents(resource_path('js/Pages/Vehicle/Transfer.vue'));

    expect($transferPage)->toContain('El vendedor no ha indicado si hay averías abiertas.');
});
