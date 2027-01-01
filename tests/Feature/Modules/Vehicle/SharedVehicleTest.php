<?php

use App\Models\User;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Documents\Models\Document;
use App\Modules\Identity\Actions\DeleteAccountAction;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Marketplace\Models\MarketplaceListing;
use App\Modules\Vehicle\Models\KmHistory;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleMember;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Modules\Vehicle\Models\VehicleTransfer;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');

    $this->owner = User::factory()->create(['name' => 'Ana Pérez Martín']);
    $this->guest = User::factory()->create(['name' => 'Luis Gómez Ruiz']);
    $this->stranger = User::factory()->create(['name' => 'Marta Otro']);
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->owner))->create([
        'brand' => 'Seat',
        'model' => 'León',
        'year' => 2020,
        'plate' => '1234ABC',
        'fuel_type' => 'gasolina',
        'current_km' => 50000,
        'purchase_price' => 12000,
    ]);
    $this->vehicle->parts = ['oil_spec' => '5W-30', 'tire_front' => '205/55 R16'];
    $this->vehicle->save();

    $this->makeInvite = fn (array $overrides = []) => VehicleMember::create([
        'vehicle_id' => $this->vehicle->id,
        'invited_by' => $this->owner->id,
        'token' => Str::random(64),
        'expires_at' => now()->addDays(VehicleMember::DAYS_VALID),
        ...$overrides,
    ]);

    $this->shareWith = function (User $user, array $permissions = []) {
        $invite = VehicleMember::create([
            'vehicle_id' => $this->vehicle->id,
            'user_id' => $user->id,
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
            ...$permissions,
        ]);

        return $invite;
    };
});

test('el dueño crea un enlace de 7 días y un solo uso, y el invitado lo acepta', function () {
    actingAs($this->owner)
        ->post(route('vehicles.members.store', $this->vehicle))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $member = VehicleMember::sole();

    expect($member->accepted_at)->toBeNull()
        ->and($member->user_id)->toBeNull()
        ->and($member->expires_at->toDateString())->toBe(now()->addDays(7)->toDateString())
        ->and(strlen($member->token))->toBe(64);

    actingAs($this->owner)->get(route('vehicles.show', $this->vehicle))
        ->assertInertia(fn ($page) => $page
            ->has('members', 1)
            ->where('members.0.status', 'pending')
            ->where('members.0.invite_url', route('shared.invites.show', $member->token)));

    actingAs($this->guest)->get(route('shared.invites.show', $member->token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('invite.vehicle.brand', 'Seat')
            ->where('invite.vehicle.model', 'León')
            ->where('invite.vehicle.year', 2020)
            ->where('invite.owner', 'Ana')
            ->missing('invite.vehicle.plate')
            ->where('message', null));

    actingAs($this->guest)->post(route('shared.invites.accept', $member->token))
        ->assertRedirect(route('shared.vehicles.show', $this->vehicle))
        ->assertSessionHasNoErrors();

    expect($member->fresh()->accepted_at)->not->toBeNull()
        ->and($member->fresh()->user_id)->toBe($this->guest->id);

    actingAs($this->owner)->get(route('vehicles.show', $this->vehicle))
        ->assertInertia(fn ($page) => $page
            ->where('members.0.status', 'accepted')
            ->where('members.0.name', 'Luis')
            ->where('members.0.invite_url', null));

    actingAs($this->guest)->get(route('shared.vehicles.show', $this->vehicle))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('vehicle.brand', 'Seat')
            ->where('vehicle.model', 'León')
            ->where('vehicle.plate', '12•• •BC')
            ->where('vehicle.current_km', 50000)
            ->where('vehicle.owner', 'Ana')
            ->missing('vehicle.vin'));

    actingAs($this->guest)->get(route('vehicles.index'))
        ->assertInertia(fn ($page) => $page
            ->has('sharedVehicles', 1)
            ->where('sharedVehicles.0.brand', 'Seat')
            ->where('sharedVehicles.0.owner', 'Ana'));
});

test('el enlace caducado, usado, revocado o propio explica el motivo sin enseñar datos', function () {
    $expired = ($this->makeInvite)(['expires_at' => now()->subDay()]);

    actingAs($this->guest)->get(route('shared.invites.show', $expired->token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('message', 'Este enlace ha caducado.')
            ->where('invite', null))
        ->assertDontSee('Seat')
        ->assertDontSee('1234ABC');

    actingAs($this->guest)->post(route('shared.invites.accept', $expired->token))
        ->assertRedirect(route('shared.invites.show', $expired->token))
        ->assertSessionHas('error', 'Este enlace ha caducado.');

    $used = ($this->makeInvite)(['user_id' => $this->guest->id, 'accepted_at' => now()]);
    actingAs($this->stranger)->get(route('shared.invites.show', $used->token))
        ->assertInertia(fn ($page) => $page
            ->where('message', 'Este enlace ya se ha usado.')
            ->where('invite', null));

    $own = ($this->makeInvite)();
    actingAs($this->owner)->get(route('shared.invites.show', $own->token))
        ->assertInertia(fn ($page) => $page
            ->where('message', 'Este coche ya es tuyo.')
            ->where('invite', null))
        ->assertDontSee('Seat');

    actingAs($this->owner)->delete(route('vehicles.members.destroy', [$this->vehicle, $own]));
    expect(VehicleMember::whereKey($own->id)->exists())->toBeFalse();

    actingAs($this->guest)->get(route('shared.invites.show', $own->token))
        ->assertInertia(fn ($page) => $page
            ->where('message', 'Este enlace ya no está disponible.')
            ->where('invite', null));
});

test('no se comparte con más de 5 personas', function () {
    actingAs($this->owner);

    for ($i = 0; $i < VehicleMember::MAX_MEMBERS; $i++) {
        $this->post(route('vehicles.members.store', $this->vehicle))->assertSessionHasNoErrors();
    }

    $this->post(route('vehicles.members.store', $this->vehicle))->assertSessionHasErrors('sharing');
    expect(VehicleMember::count())->toBe(VehicleMember::MAX_MEMBERS);

    VehicleMember::query()->delete();

    foreach (User::factory()->count(VehicleMember::MAX_MEMBERS)->create() as $user) {
        ($this->shareWith)($user);
    }

    $this->post(route('vehicles.members.store', $this->vehicle))->assertSessionHasErrors('sharing');
    expect(VehicleMember::count())->toBe(VehicleMember::MAX_MEMBERS);

    $overflow = ($this->makeInvite)();
    $extraUser = User::factory()->create();
    actingAs($extraUser)
        ->post(route('shared.invites.accept', $overflow->token))
        ->assertRedirect(route('shared.invites.show', $overflow->token))
        ->assertSessionHas('error', 'Este coche ya está compartido con el máximo de personas.');
    expect($overflow->fresh()->accepted_at)->toBeNull();
});

test('crear invitaciones tiene límite de peticiones', function () {
    actingAs($this->owner);

    for ($i = 0; $i < 10; $i++) {
        $this->post(route('vehicles.members.store', $this->vehicle))->assertRedirect();
        $this->delete(route('vehicles.members.destroy', [$this->vehicle, VehicleMember::sole()]));
    }

    $this->post(route('vehicles.members.store', $this->vehicle))->assertStatus(429);
});

test('la ficha compartida enseña solo lo permitido y sin costes, facturas ni avisos privados', function () {
    ($this->shareWith)($this->guest);

    Storage::disk('local')->put('documents/factura.pdf', 'factura');
    $document = Document::create([
        'vehicle_id' => $this->vehicle->id,
        'type' => 'factura',
        'title' => 'Factura secreta',
        'file_path' => 'documents/factura.pdf',
        'file_size' => 7,
        'mime_type' => 'application/pdf',
        'amount' => 987.65,
    ]);

    MaintenanceEntry::create([
        'vehicle_id' => $this->vehicle->id,
        'document_id' => $document->id,
        'type' => 'aceite',
        'title' => 'Cambio de aceite',
        'description' => 'Con filtro nuevo',
        'service_date' => '2026-01-10',
        'km_at_service' => 48000,
        'cost' => 9876.54,
    ]);
    $this->vehicle->issues()->create([
        'title' => 'Ruido abierto',
        'description' => 'Chirrido',
        'reported_date' => '2026-02-01',
        'km' => 49000,
        'photo_path' => 'issues/ruido.jpg',
    ]);
    $closed = $this->vehicle->issues()->create([
        'title' => 'Avería cerrada antigua',
        'reported_date' => '2025-01-01',
        'km' => 30000,
    ]);
    $closed->close();
    $this->vehicle->expenses()->create(['category' => 'multa', 'amount' => 1234.56, 'spent_at' => '2026-01-01']);
    VehiclePhoto::factory()->create(['vehicle_id' => $this->vehicle->id, 'file_path' => 'vehicles/foto.jpg']);
    AlertRule::create([
        'vehicle_id' => $this->vehicle->id,
        'type' => 'itv',
        'trigger_date' => now()->addDays(3)->toDateString(),
        'advance_days' => 30,
        'advance_km' => 1000,
        'is_active' => true,
    ]);
    AlertRule::create([
        'vehicle_id' => $this->vehicle->id,
        'type' => 'seguro',
        'trigger_date' => now()->addDays(120)->toDateString(),
        'advance_days' => 30,
        'advance_km' => 1000,
        'is_active' => true,
    ]);

    actingAs($this->guest)->get(route('shared.vehicles.show', $this->vehicle))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('vehicle.brand', 'Seat')
            ->where('vehicle.model', 'León')
            ->where('vehicle.plate', '12•• •BC')
            ->where('vehicle.current_km', 50000)
            ->where('vehicle.parts.oil_spec', '5W-30')
            ->where('vehicle.parts.tire_front', '205/55 R16')
            ->missing('vehicle.purchase_price')
            ->missing('vehicle.vin')
            ->missing('vehicle.qr_token')
            ->missing('photos')
            ->missing('documents')
            ->missing('expenses')
            ->has('entries', 1)
            ->where('entries.0.title', 'Cambio de aceite')
            ->where('entries.0.km_at_service', 48000)
            ->missing('entries.0.cost')
            ->missing('entries.0.document_id')
            ->missing('entries.0.has_invoice')
            ->missing('entries.0.invoice_url')
            ->has('issues', 1)
            ->where('issues.0.title', 'Ruido abierto')
            ->missing('issues.0.photo_url')
            ->has('alerts', 2)
            ->where('alerts.0.stage', 'proxima')
            ->where('alerts.1.stage', 'proxima'))
        ->assertDontSee('9876.54')
        ->assertDontSee('987.65')
        ->assertDontSee('1234.56')
        ->assertDontSee('Factura secreta')
        ->assertDontSee('Avería cerrada antigua')
        ->assertDontSee('vehicles/foto.jpg');
});

test('el invitado apunta kilómetros, mantenimiento y avería con las reglas del dueño', function () {
    ($this->shareWith)($this->guest);

    actingAs($this->guest)->post(route('shared.vehicles.km.store', $this->vehicle), [
        'km' => 50500,
        'recorded_at' => now()->toDateString(),
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($this->vehicle->fresh()->current_km)->toBe(50500)
        ->and(KmHistory::where('vehicle_id', $this->vehicle->id)->where('km', 50500)->exists())->toBeTrue();

    actingAs($this->guest)->post(route('shared.vehicles.km.store', $this->vehicle), [
        'km' => -5,
        'recorded_at' => now()->addDay()->toDateString(),
    ])->assertSessionHasErrors(['km', 'recorded_at']);

    actingAs($this->guest)->post(route('shared.vehicles.maintenance.store', $this->vehicle), [
        'type' => 'aceite',
        'title' => 'Cambio en casa',
        'description' => 'Hecho por Luis',
        'km_at_service' => 50500,
        'service_date' => now()->toDateString(),
        'cost' => '45.50',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $entry = MaintenanceEntry::sole();
    expect($entry->vehicle_id)->toBe($this->vehicle->id)
        ->and($entry->title)->toBe('Cambio en casa')
        ->and($entry->description)->toBe('Hecho por Luis')
        ->and($entry->cost)->toBe('45.50')
        ->and($entry->document_id)->toBeNull();

    actingAs($this->guest)->post(route('shared.vehicles.maintenance.store', $this->vehicle), [
        'type' => 'inventado',
        'title' => '',
        'km_at_service' => -1,
        'service_date' => now()->addDay()->toDateString(),
    ])->assertSessionHasErrors(['type', 'title', 'km_at_service', 'service_date']);

    actingAs($this->guest)->post(route('shared.vehicles.issues.store', $this->vehicle), [
        'title' => 'Ruido en la rueda',
        'description' => 'Suena al girar',
        'reported_date' => now()->toDateString(),
        'km' => 50500,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $issue = VehicleIssue::sole();
    expect($issue->vehicle_id)->toBe($this->vehicle->id)
        ->and($issue->title)->toBe('Ruido en la rueda')
        ->and($issue->isOpen())->toBeTrue()
        ->and($issue->photo_path)->toBeNull();

    actingAs($this->guest)->post(route('shared.vehicles.issues.store', $this->vehicle), [
        'title' => '',
        'reported_date' => now()->addDay()->toDateString(),
        'km' => -5,
    ])->assertSessionHasErrors(['title', 'reported_date', 'km']);

    expect(MaintenanceEntry::count())->toBe(1)
        ->and(VehicleIssue::count())->toBe(1);
});

test('cuando el invitado apunta km, un trabajo o una avería el dueño recibe un aviso en la app', function () {
    ($this->shareWith)($this->guest);

    actingAs($this->guest)->post(route('shared.vehicles.km.store', $this->vehicle), [
        'km' => 50500, 'recorded_at' => now()->toDateString(),
    ])->assertSessionHasNoErrors();

    actingAs($this->guest)->post(route('shared.vehicles.maintenance.store', $this->vehicle), [
        'type' => 'aceite', 'title' => 'Cambio en casa', 'km_at_service' => 50500, 'service_date' => now()->toDateString(),
    ])->assertSessionHasNoErrors();

    actingAs($this->guest)->post(route('shared.vehicles.issues.store', $this->vehicle), [
        'title' => 'Ruido en la rueda', 'reported_date' => now()->toDateString(), 'km' => 50500,
    ])->assertSessionHasNoErrors();

    $avisos = Notification::where('user_id', $this->owner->id)->orderBy('id')->get();
    expect($avisos)->toHaveCount(3)
        ->and($avisos[0]->type)->toBe('compartido')
        ->and($avisos[0]->title)->toBe('Luis ha apuntado los kilómetros de tu Seat León')
        ->and($avisos[0]->body)->toBe('50.500 km')
        ->and($avisos[1]->title)->toBe('Luis ha apuntado un trabajo en tu Seat León')
        ->and($avisos[1]->body)->toBe('Cambio en casa')
        ->and($avisos[2]->title)->toBe('Luis ha apuntado una avería en tu Seat León')
        ->and($avisos[2]->body)->toBe('Ruido en la rueda')
        ->and($avisos->pluck('vehicle_id')->unique()->all())->toBe([$this->vehicle->id])
        ->and($avisos[0]->data['url'])->toBe(route('vehicles.show', $this->vehicle, false))
        ->and(Notification::where('user_id', $this->guest->id)->count())->toBe(0);
});

test('el invitado y un extraño no pueden editar ni borrar nada del coche ni ver zonas privadas', function () {
    $entry = MaintenanceEntry::create([
        'vehicle_id' => $this->vehicle->id,
        'type' => 'aceite',
        'title' => 'Aceite del dueño',
        'service_date' => '2026-01-10',
        'km_at_service' => 48000,
        'cost' => 80,
    ]);
    $issue = $this->vehicle->issues()->create([
        'title' => 'Avería del dueño',
        'reported_date' => '2026-02-01',
        'km' => 49000,
        'photo_path' => 'issues/foto.jpg',
    ]);
    Storage::disk('local')->put('issues/foto.jpg', 'foto');
    Storage::disk('local')->put('documents/factura.pdf', 'factura');
    $document = Document::create([
        'vehicle_id' => $this->vehicle->id,
        'type' => 'factura',
        'title' => 'Factura',
        'file_path' => 'documents/factura.pdf',
        'file_size' => 7,
        'mime_type' => 'application/pdf',
    ]);
    $expense = $this->vehicle->expenses()->create(['category' => 'multa', 'amount' => 100, 'spent_at' => '2026-01-01']);
    $photo = VehiclePhoto::factory()->create(['vehicle_id' => $this->vehicle->id, 'file_path' => 'vehicles/foto.jpg']);
    $reading = $this->vehicle->kmHistory()->create(['km' => 50000, 'recorded_at' => '2026-01-01']);
    $pending = ($this->makeInvite)();

    ($this->shareWith)($this->guest);

    $forbidden = [
        ['GET', route('vehicles.show', $this->vehicle), []],
        ['GET', route('vehicles.edit', $this->vehicle), []],
        ['PUT', route('vehicles.update', $this->vehicle), ['plate' => '9999ZZZ']],
        ['DELETE', route('vehicles.destroy', $this->vehicle), []],
        ['GET', route('vehicles.photos.index', $this->vehicle), []],
        ['PUT', route('vehicles.photos.update', [$this->vehicle, $photo]), []],
        ['DELETE', route('vehicles.photos.destroy', [$this->vehicle, $photo]), []],
        ['PUT', route('vehicles.parts.update', $this->vehicle), ['oil_spec' => 'Cámbialo']],
        ['PUT', route('vehicles.share.update', $this->vehicle), ['share_history' => true, 'share_invoices' => true]],
        ['POST', route('vehicles.share.regenerate', $this->vehicle), []],
        ['GET', route('vehicles.share.qr', $this->vehicle), []],
        ['GET', route('vehicles.report', $this->vehicle), []],
        ['POST', route('vehicles.transfer.store', $this->vehicle), ['include_invoices' => false]],
        ['POST', route('vehicles.members.store', $this->vehicle), []],
        ['DELETE', route('vehicles.members.destroy', [$this->vehicle, $pending]), []],
        ['GET', route('documents.vehicle.index', $this->vehicle), []],
        ['GET', route('documents.show', $document), []],
        ['GET', route('documents.file', $document), []],
        ['DELETE', route('documents.destroy', $document), []],
        ['GET', route('expenses.index', $this->vehicle), []],
        ['POST', route('expenses.store', $this->vehicle), ['category' => 'multa', 'amount' => 10, 'spent_at' => now()->toDateString()]],
        ['PUT', route('expenses.update', $expense), ['category' => 'multa', 'amount' => 99, 'spent_at' => now()->toDateString()]],
        ['DELETE', route('expenses.destroy', $expense), []],
        ['GET', route('maintenance.vehicle.index', $this->vehicle), []],
        ['GET', route('maintenance.create', $this->vehicle), []],
        ['POST', route('maintenance.store', $this->vehicle), ['type' => 'aceite', 'title' => 'X', 'km_at_service' => 1, 'service_date' => now()->toDateString()]],
        ['GET', route('maintenance.edit', $entry), []],
        ['PUT', route('maintenance.update', $entry), ['type' => 'aceite', 'title' => 'X', 'km_at_service' => 1, 'service_date' => now()->toDateString()]],
        ['DELETE', route('maintenance.destroy', $entry), []],
        ['GET', route('maintenance.invoice', $entry), []],
        ['POST', route('vehicles.km.store', $this->vehicle), ['km' => 51000, 'recorded_at' => now()->toDateString()]],
        ['DELETE', route('vehicles.km.destroy', $reading), []],
        ['POST', route('issues.store', $this->vehicle), ['title' => 'X', 'reported_date' => now()->toDateString(), 'km' => 1]],
        ['PUT', route('issues.close', $issue), []],
        ['PUT', route('issues.reopen', $issue), []],
        ['DELETE', route('issues.destroy', $issue), []],
        ['GET', route('issues.photo', $issue), []],
    ];

    foreach ([$this->guest, $this->stranger] as $user) {
        config()->set('subscription.features', ['marketplace.create' => ['plans' => ['free']]]);

        foreach ($forbidden as [$method, $url, $data]) {
            $response = $this->actingAs($user)->call($method, $url, $data);
            expect($response->status())->toBe(403, "{$method} {$url} para {$user->name} dio {$response->status()}");
        }

        $this->actingAs($user)->post(route('marketplace.store-listing'), [
            'vehicle_id' => $this->vehicle->id,
            'title' => 'Vendo el coche de otro',
            'description' => 'No debería poder',
            'price' => 5000,
            'is_negotiable' => false,
            'location_city' => 'Madrid',
            'location_region' => 'Madrid',
        ])->assertSessionHasErrors('vehicle_id');
    }

    $this->app['auth']->forgetGuards();

    foreach ($forbidden as [$method, $url, $data]) {
        $this->call($method, $url, $data)->assertRedirect(route('login'));
    }

    expect($this->vehicle->fresh()->garage->user_id)->toBe($this->owner->id)
        ->and($entry->fresh()->title)->toBe('Aceite del dueño')
        ->and($entry->fresh()->cost)->toBe('80.00')
        ->and($issue->fresh()->isOpen())->toBeTrue()
        ->and($document->fresh())->not->toBeNull()
        ->and($expense->fresh()->amount)->toBe('100.00')
        ->and($photo->fresh())->not->toBeNull()
        ->and($reading->fresh())->not->toBeNull()
        ->and($pending->fresh())->not->toBeNull()
        ->and(MaintenanceEntry::count())->toBe(1)
        ->and(VehicleIssue::count())->toBe(1)
        ->and(MarketplaceListing::count())->toBe(0)
        ->and(KmHistory::where('km', 51000)->exists())->toBeFalse();
});

test('un extraño no entra en el coche compartido y el invitado solo entra en el suyo', function () {
    ($this->shareWith)($this->guest);

    $otherVehicle = Vehicle::factory()->for(Garage::factory()->for($this->owner))->create();

    $shared = [
        ['GET', route('shared.vehicles.show', $this->vehicle), []],
        ['POST', route('shared.vehicles.km.store', $this->vehicle), ['km' => 51000, 'recorded_at' => now()->toDateString()]],
        ['POST', route('shared.vehicles.maintenance.store', $this->vehicle), ['type' => 'aceite', 'title' => 'X', 'km_at_service' => 1, 'service_date' => now()->toDateString()]],
        ['POST', route('shared.vehicles.issues.store', $this->vehicle), ['title' => 'X', 'reported_date' => now()->toDateString(), 'km' => 1]],
        ['DELETE', route('shared.vehicles.leave', $this->vehicle), []],
    ];

    foreach ($shared as [$method, $url, $data]) {
        expect($this->actingAs($this->stranger)->call($method, $url, $data)->status())->toBe(403);
        expect($this->actingAs($this->guest)->call($method, str_replace($this->vehicle->id, $otherVehicle->id, $url), $data)->status())->toBe(403);
    }

    expect(KmHistory::where('km', 51000)->exists())->toBeFalse()
        ->and(MaintenanceEntry::count())->toBe(0)
        ->and(VehicleIssue::count())->toBe(0);
});

test('sin sesión las rutas de compartir llevan a iniciar sesión', function () {
    $invite = ($this->makeInvite)();

    $routes = [
        ['GET', route('shared.invites.show', $invite->token), []],
        ['POST', route('shared.invites.accept', $invite->token), []],
        ['GET', route('shared.vehicles.show', $this->vehicle), []],
        ['POST', route('shared.vehicles.km.store', $this->vehicle), ['km' => 1, 'recorded_at' => now()->toDateString()]],
        ['POST', route('shared.vehicles.maintenance.store', $this->vehicle), []],
        ['POST', route('shared.vehicles.issues.store', $this->vehicle), []],
        ['DELETE', route('shared.vehicles.leave', $this->vehicle), []],
        ['POST', route('vehicles.members.store', $this->vehicle), []],
    ];

    foreach ($routes as [$method, $url, $data]) {
        $this->call($method, $url, $data)->assertRedirect(route('login'));
    }
});

test('el acceso se corta al revocar, al salir, al transferir y al borrar una cuenta', function () {
    ($this->shareWith)($this->guest);
    actingAs($this->guest)->get(route('shared.vehicles.show', $this->vehicle))->assertOk();

    $member = VehicleMember::where('user_id', $this->guest->id)->sole();
    actingAs($this->owner)->delete(route('vehicles.members.destroy', [$this->vehicle, $member]))->assertSessionHasNoErrors();

    actingAs($this->guest)->get(route('shared.vehicles.show', $this->vehicle))->assertForbidden();
    actingAs($this->guest)->post(route('shared.vehicles.km.store', $this->vehicle), [
        'km' => 51000,
        'recorded_at' => now()->toDateString(),
    ])->assertForbidden();

    ($this->shareWith)($this->guest);
    actingAs($this->guest)->get(route('shared.vehicles.show', $this->vehicle))->assertOk();
    actingAs($this->guest)->delete(route('shared.vehicles.leave', $this->vehicle))
        ->assertRedirect(route('vehicles.index'));
    expect(VehicleMember::where('user_id', $this->guest->id)->exists())->toBeFalse();
    actingAs($this->guest)->get(route('shared.vehicles.show', $this->vehicle))->assertForbidden();

    ($this->shareWith)($this->guest);
    $buyer = User::factory()->create();
    actingAs($this->owner)->post(route('vehicles.transfer.store', $this->vehicle), ['include_invoices' => false]);
    $transfer = VehicleTransfer::sole();
    actingAs($buyer)->post(route('transfers.accept', $transfer->token))
        ->assertRedirect(route('vehicles.show', $this->vehicle));

    expect(VehicleMember::where('vehicle_id', $this->vehicle->id)->count())->toBe(0);
    actingAs($this->guest)->get(route('shared.vehicles.show', $this->vehicle))->assertForbidden();
    actingAs($this->guest)->get(route('vehicles.index'))
        ->assertInertia(fn ($page) => $page->has('sharedVehicles', 0));
});

test('borrar la cuenta del dueño o del invitado elimina el acceso compartido', function () {
    ($this->shareWith)($this->guest);

    app(DeleteAccountAction::class)->execute($this->guest);
    expect(VehicleMember::where('user_id', $this->guest->id)->exists())->toBeFalse()
        ->and(Vehicle::whereKey($this->vehicle->id)->exists())->toBeTrue();

    $secondGuest = User::factory()->create();
    ($this->shareWith)($secondGuest);
    expect(VehicleMember::where('user_id', $secondGuest->id)->exists())->toBeTrue();

    app(DeleteAccountAction::class)->execute($this->owner);

    expect(VehicleMember::count())->toBe(0)
        ->and(Vehicle::whereKey($this->vehicle->id)->exists())->toBeFalse();
});
