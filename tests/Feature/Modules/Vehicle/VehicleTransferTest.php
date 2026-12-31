<?php

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Modules\Vehicle\Models\VehicleTransfer;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Storage::fake('local');
    $this->seller = User::factory()->create();
    $this->buyer = User::factory()->create();
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->seller))->create(['purchase_price' => 9000, 'share_invoices' => true]);

    foreach (['factura', 'seguro', 'itv'] as $type) {
        Storage::disk('local')->put("documents/{$type}.pdf", $type);
        $this->{$type} = $this->vehicle->documents()->create(['type' => $type, 'title' => $type, 'file_path' => "documents/{$type}.pdf"]);
    }

    $this->entry = $this->vehicle->maintenanceEntries()->create([
        'type' => 'aceite', 'title' => 'Aceite', 'service_date' => '2026-01-01', 'km_at_service' => 1000,
        'cost' => 80, 'notes' => 'privada', 'document_id' => $this->factura->id,
    ]);
    $this->vehicle->expenses()->create(['category' => 'multa', 'amount' => 100, 'spent_at' => '2026-01-01']);

    $this->offer = function (bool $invoices): VehicleTransfer {
        actingAs($this->seller)->post(route('vehicles.transfer.store', $this->vehicle), ['include_invoices' => $invoices]);

        return VehicleTransfer::sole();
    };
});

test('el comprador recibe el historial y no lo personal del vendedor', function () {
    $transfer = ($this->offer)(false);
    $oldToken = $this->vehicle->qr_token;

    actingAs($this->buyer)->get(route('transfers.show', $transfer->token))->assertOk();
    actingAs($this->buyer)->post(route('transfers.accept', $transfer->token))->assertRedirect(route('vehicles.show', $this->vehicle));

    $vehicle = $this->vehicle->fresh();

    expect($vehicle->garage->user_id)->toBe($this->buyer->id)
        ->and($vehicle->purchase_price)->toBeNull()
        ->and($vehicle->share_invoices)->toBeFalse()
        ->and($vehicle->qr_token)->not->toBe($oldToken)
        ->and($vehicle->expenses()->count())->toBe(0)
        ->and($vehicle->documents()->pluck('type')->all())->toBe(['itv'])
        ->and($this->entry->fresh()->only(['title', 'notes', 'cost', 'document_id']))
        ->toBe(['title' => 'Aceite', 'notes' => null, 'cost' => null, 'document_id' => null])
        ->and(Notification::where('user_id', $this->seller->id)->where('type', 'traspaso')->exists())->toBeTrue();

    Storage::disk('local')->assertMissing(['documents/factura.pdf', 'documents/seguro.pdf']);
    Storage::disk('local')->assertExists('documents/itv.pdf');
    actingAs($this->seller)->get(route('vehicles.show', $vehicle))->assertForbidden();
});

test('flujo completo: el comprador acepta y recibe ficha, fotos, km y mantenimientos sin lo privado', function () {
    Storage::fake('public');
    $photo = VehiclePhoto::factory()->create(['vehicle_id' => $this->vehicle->id, 'category' => 'lateral']);
    Storage::disk('public')->put($photo->file_path, 'foto');
    $this->vehicle->kmHistory()->create([
        'km' => 1000, 'recorded_at' => '2025-12-01', 'source' => 'manual', 'notes' => 'Nota privada del vendedor',
    ]);
    $this->vehicle->parts = ['oil_spec' => '5W-30', 'notes' => 'Nota privada de piezas'];
    $this->vehicle->save();
    $kmCount = $this->vehicle->kmHistory()->count();
    $transfer = ($this->offer)(false);

    actingAs($this->buyer)->get(route('transfers.show', $transfer->token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Vehicle/Transfer')
            ->where('vehicle.plate', $this->vehicle->plate)
            ->where('isOwner', false)
            ->where('summary.entries', 1));

    actingAs($this->buyer)->post(route('transfers.accept', $transfer->token))
        ->assertRedirect(route('vehicles.show', $this->vehicle));

    actingAs($this->buyer)->get(route('vehicles.show', $this->vehicle))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Vehicle/Show')
            ->where('vehicle.brand', $this->vehicle->brand)
            ->where('vehicle.model', $this->vehicle->model)
            ->where('vehicle.current_km', $this->vehicle->current_km)
            ->has('vehicle.photos', 1)
            ->has('vehicle.maintenance_entries', 1)
            ->where('vehicle.maintenance_entries.0.title', 'Aceite')
            ->where('vehicle.maintenance_entries.0.notes', null)
            ->where('vehicle.maintenance_entries.0.cost', null));

    $vehicle = $this->vehicle->fresh();
    expect($vehicle->garage->user_id)->toBe($this->buyer->id)
        ->and(VehiclePhoto::find($photo->id))->not->toBeNull()
        ->and($vehicle->kmHistory()->count())->toBe($kmCount)
        ->and($vehicle->kmHistory()->whereNotNull('notes')->count())->toBe(0)
        ->and($vehicle->parts)->toBe(['oil_spec' => '5W-30'])
        ->and($vehicle->expenses()->count())->toBe(0)
        ->and($vehicle->documents()->pluck('type')->all())->toBe(['itv'])
        ->and($vehicle->maintenanceEntries()->sole()->notes)->toBeNull();
    Storage::disk('public')->assertExists($photo->file_path);
    Storage::disk('local')->assertMissing(['documents/factura.pdf', 'documents/seguro.pdf']);
    Storage::disk('local')->assertExists('documents/itv.pdf');
    actingAs($this->buyer)->get(route('transfers.show', $transfer->token))->assertNotFound();
    actingAs($this->seller)->get(route('vehicles.show', $vehicle))->assertForbidden();
});

test('el traspaso borra las averías del vendedor y sus fotos', function () {
    $photoPath = "issues/{$this->vehicle->id}/ruido.jpg";
    Storage::disk('local')->put($photoPath, 'foto');
    $this->vehicle->issues()->create([
        'title' => 'Ruido al frenar',
        'reported_date' => '2026-01-01',
        'km' => 1000,
        'photo_path' => $photoPath,
    ]);

    $transfer = ($this->offer)(false);
    actingAs($this->buyer)->post(route('transfers.accept', $transfer->token))->assertRedirect(route('vehicles.show', $this->vehicle));

    expect(VehicleIssue::count())->toBe(0);
    Storage::disk('local')->assertMissing($photoPath);
});

test('con las facturas incluidas, las conserva con su coste', function () {
    $transfer = ($this->offer)(true);

    actingAs($this->buyer)->post(route('transfers.accept', $transfer->token));

    expect($this->entry->fresh()->hasInvoice())->toBeTrue()
        ->and($this->entry->fresh()->cost)->toBe('80.00');
});

test('no se acepta el propio coche, ni dos veces, ni caducado o cancelado', function () {
    $transfer = ($this->offer)(false);

    actingAs($this->seller)->post(route('transfers.accept', $transfer->token))->assertSessionHasErrors('transfer');
    expect($this->vehicle->fresh()->garage->user_id)->toBe($this->seller->id);

    $this->travel(VehicleTransfer::DAYS_VALID + 1)->days();
    actingAs($this->buyer)->post(route('transfers.accept', $transfer->token))->assertNotFound();
    $this->travelBack();

    actingAs($this->seller)->delete(route('vehicles.transfer.destroy', $this->vehicle));
    actingAs($this->buyer)->get(route('transfers.show', $transfer->token))->assertNotFound();
});

test('respeta el límite de coches del comprador y solo el dueño puede ofrecerlo', function () {
    config()->set('subscription.vehicle_limit_enabled', true);
    config()->set('subscription.features', ['vehicles.create' => ['limits' => ['free' => 1]]]);
    Vehicle::factory()->for(Garage::factory()->for($this->buyer))->create();
    $transfer = ($this->offer)(false);

    actingAs($this->buyer)->post(route('transfers.accept', $transfer->token))->assertSessionHasErrors('transfer');
    actingAs($this->buyer)->post(route('vehicles.transfer.store', $this->vehicle), ['include_invoices' => false])->assertForbidden();
});

test('con el tope de coches apagado, el traspaso se acepta aunque el comprador tenga coches', function () {
    config()->set('subscription.vehicle_limit_enabled', false);
    config()->set('subscription.features', ['vehicles.create' => ['limits' => ['free' => 1]]]);
    Vehicle::factory()->for(Garage::factory()->for($this->buyer))->create();
    $transfer = ($this->offer)(false);

    actingAs($this->buyer)->post(route('transfers.accept', $transfer->token))->assertRedirect(route('vehicles.show', $this->vehicle));

    expect($this->vehicle->fresh()->garage->user_id)->toBe($this->buyer->id);
});

test('un traspaso para un correo sin cuenta pide registrarse y no filtra datos hasta aceptar', function () {
    $transfer = ($this->offer)(true);
    auth()->logout();

    $this->get(route('transfers.show', $transfer->token))
        ->assertRedirect(route('login'))
        ->assertDontSee($this->vehicle->plate)
        ->assertDontSee($this->seller->email);

    $this->post('/register', [
        'name' => 'Comprador Nuevo',
        'email' => 'nuevo@ejemplo.test',
        'password' => 'password',
        'password_confirmation' => 'password',
        'gdpr_consent' => '1',
    ])->assertRedirect(route('transfers.show', $transfer->token));
    $this->assertAuthenticated();

    $this->get(route('transfers.show', $transfer->token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Vehicle/Transfer')
            ->where('vehicle.plate', $this->vehicle->plate)
            ->where('isOwner', false))
        ->assertDontSee($this->seller->email)
        ->assertDontSee('privada')
        ->assertDontSee('9000')
        ->assertDontSee('multa');

    $this->post(route('transfers.accept', $transfer->token))
        ->assertRedirect(route('vehicles.show', $this->vehicle));

    $recipient = User::where('email', 'nuevo@ejemplo.test')->sole();
    expect($this->vehicle->fresh()->garage->user_id)->toBe($recipient->id)
        ->and($this->vehicle->fresh()->maintenanceEntries()->sole()->notes)->toBeNull()
        ->and($this->vehicle->fresh()->expenses()->count())->toBe(0);
    actingAs($this->seller)->get(route('vehicles.show', $this->vehicle))->assertForbidden();
});
