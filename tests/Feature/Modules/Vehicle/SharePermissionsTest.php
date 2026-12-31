<?php

use App\Models\User;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Documents\Models\Document;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\MaintenancePhoto;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleMember;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Modules\Vehicle\Models\VehicleShareLink;
use App\Modules\Vehicle\Support\SharePermissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');

    $this->owner = User::factory()->create(['name' => 'Ana Pérez Martín']);
    $this->guest = User::factory()->create(['name' => 'Luis Gómez Ruiz']);
    $this->otherOwner = User::factory()->create(['name' => 'Marta Otro']);

    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->owner))->create([
        'brand' => 'Seat',
        'model' => 'León',
        'year' => 2020,
        'plate' => '1234ABC',
        'vin' => 'WVWZZZ1KZAW000001',
        'fuel_type' => 'gasolina',
        'current_km' => 50000,
        'purchase_price' => 12000,
    ]);

    $this->otherVehicle = Vehicle::factory()->for(Garage::factory()->for($this->otherOwner))->create([
        'brand' => 'Opel',
        'model' => 'Astra',
        'plate' => '9999ZZZ',
    ]);

    Storage::disk('local')->put('documents/factura.pdf', 'factura');
    $this->invoiceDocument = Document::create([
        'vehicle_id' => $this->vehicle->id,
        'type' => 'factura',
        'title' => 'Factura secreta',
        'file_path' => 'documents/factura.pdf',
        'file_size' => 7,
        'mime_type' => 'application/pdf',
        'amount' => 987.65,
    ]);

    Storage::disk('local')->put('documents/itv.pdf', 'itv');
    $this->itvDocument = Document::create([
        'vehicle_id' => $this->vehicle->id,
        'type' => 'itv',
        'title' => 'ITV de la casa',
        'file_path' => 'documents/itv.pdf',
        'file_size' => 3,
        'mime_type' => 'application/pdf',
        'expiry_date' => now()->addYear()->toDateString(),
    ]);

    $this->entry = MaintenanceEntry::create([
        'vehicle_id' => $this->vehicle->id,
        'document_id' => $this->invoiceDocument->id,
        'type' => 'aceite',
        'title' => 'Cambio de aceite',
        'description' => 'Con filtro nuevo',
        'service_date' => '2026-01-10',
        'km_at_service' => 48000,
        'cost' => 9876.54,
    ]);

    Storage::disk('local')->put('maintenance/foto.jpg', 'foto');
    $this->maintenancePhoto = MaintenancePhoto::create([
        'maintenance_entry_id' => $this->entry->id,
        'file_path' => 'maintenance/foto.jpg',
    ]);

    $this->issue = $this->vehicle->issues()->create([
        'title' => 'Ruido abierto',
        'description' => 'Chirrido',
        'reported_date' => '2026-02-01',
        'km' => 49000,
    ]);

    $this->vehicle->expenses()->create([
        'category' => 'multa',
        'amount' => 1234.56,
        'spent_at' => '2026-01-01',
    ]);

    AlertRule::create([
        'vehicle_id' => $this->vehicle->id,
        'type' => 'itv',
        'trigger_date' => now()->addDays(3)->toDateString(),
        'advance_days' => 30,
        'advance_km' => 1000,
        'is_active' => true,
    ]);

    $this->vehicle->kmHistory()->create([
        'km' => 50000,
        'recorded_at' => '2026-01-15',
        'source' => 'manual',
    ]);

    Storage::disk('public')->put("vehicles/{$this->vehicle->id}/photos/foto.jpg", 'foto');
    $this->vehiclePhoto = VehiclePhoto::factory()->create([
        'vehicle_id' => $this->vehicle->id,
        'category' => 'principal',
        'file_path' => "vehicles/{$this->vehicle->id}/photos/foto.jpg",
    ]);

    $this->otherEntry = $this->otherVehicle->maintenanceEntries()->create([
        'type' => 'aceite',
        'title' => 'Trabajo ajeno',
        'service_date' => '2026-01-01',
        'km_at_service' => 1000,
    ]);
    Storage::disk('local')->put('maintenance/ajena.jpg', 'foto');
    $this->otherMaintenancePhoto = MaintenancePhoto::create([
        'maintenance_entry_id' => $this->otherEntry->id,
        'file_path' => 'maintenance/ajena.jpg',
    ]);

    Storage::disk('local')->put('documents/ajena.pdf', 'ajena');
    $this->otherDocument = Document::create([
        'vehicle_id' => $this->otherVehicle->id,
        'type' => 'itv',
        'title' => 'ITV ajena',
        'file_path' => 'documents/ajena.pdf',
        'file_size' => 5,
        'mime_type' => 'application/pdf',
    ]);

    Storage::disk('public')->put("vehicles/{$this->otherVehicle->id}/photos/ajena.jpg", 'foto');
    $this->otherPhoto = VehiclePhoto::factory()->create([
        'vehicle_id' => $this->otherVehicle->id,
        'category' => 'principal',
        'file_path' => "vehicles/{$this->otherVehicle->id}/photos/ajena.jpg",
    ]);

    $this->member = VehicleMember::create([
        'vehicle_id' => $this->vehicle->id,
        'user_id' => $this->guest->id,
        'invited_by' => $this->owner->id,
        'token' => Str::random(64),
        'expires_at' => now()->addDays(VehicleMember::DAYS_VALID),
        'accepted_at' => now(),
    ]);
});

function setMemberPermissions(VehicleMember $member, array $permissions): void
{
    $member->update(SharePermissions::toColumns($permissions));
}

function makeShareLink(Vehicle $vehicle, array $permissions, string $name = 'Para un comprador'): VehicleShareLink
{
    return $vehicle->shareLinks()->create([
        'name' => $name,
        'token' => Str::random(64),
        ...SharePermissions::toColumns($permissions, false),
    ]);
}

test('la migracion de permisos conserva las acciones de los miembros que ya compartian el coche', function () {
    $this->artisan('migrate:rollback', ['--path' => 'database/migrations/2026_12_30_000001_add_permissions_to_sharing.php'])->assertSuccessful();

    $id = DB::table('vehicle_members')->insertGetId([
        'vehicle_id' => $this->vehicle->id,
        'user_id' => $this->guest->id,
        'invited_by' => $this->owner->id,
        'token' => Str::random(64),
        'expires_at' => now()->addDays(VehicleMember::DAYS_VALID),
        'accepted_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->artisan('migrate')->assertSuccessful();

    $member = VehicleMember::findOrFail($id);

    expect($member->can_view_history)->toBeTrue()
        ->and($member->can_view_issues)->toBeTrue()
        ->and($member->can_view_alerts)->toBeTrue()
        ->and($member->can_view_km)->toBeTrue()
        ->and($member->can_add_maintenance)->toBeTrue()
        ->and($member->can_update_km)->toBeTrue()
        ->and($member->can_add_issues)->toBeTrue()
        ->and($member->can_view_photos)->toBeFalse()
        ->and($member->can_view_invoices)->toBeFalse();
});

test('al invitar y al cambiar permisos se guardan los presets y las casillas', function () {
    actingAs($this->owner)
        ->post(route('vehicles.members.store', $this->vehicle), ['preset' => 'casa'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $casa = VehicleMember::query()->latest('id')->firstOrFail();
    expect($casa->permissions())->toMatchArray(SharePermissions::MEMBER_PRESETS['casa']);

    actingAs($this->owner)
        ->post(route('vehicles.members.store', $this->vehicle), [
            'permissions' => ['history' => true, 'km' => true, 'update_km' => true],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $custom = VehicleMember::query()->latest('id')->firstOrFail();
    expect($custom->can_view_history)->toBeTrue()
        ->and($custom->can_view_km)->toBeTrue()
        ->and($custom->can_update_km)->toBeTrue()
        ->and($custom->can_view_invoices)->toBeFalse()
        ->and($custom->can_add_maintenance)->toBeFalse();

    actingAs($this->owner)
        ->put(route('vehicles.members.update', [$this->vehicle, $this->member]), [
            'preset' => 'casa',
            'permissions' => ['invoices' => false],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($this->member->fresh()->can_view_invoices)->toBeFalse()
        ->and($this->member->fresh()->can_view_photos)->toBeTrue()
        ->and($this->member->fresh()->can_add_issues)->toBeTrue();

    actingAs($this->guest)
        ->put(route('vehicles.members.update', [$this->vehicle, $this->member]), ['preset' => 'casa'])
        ->assertForbidden();
});

test('cada permiso de ver del invitado abre solo lo suyo y sin permiso no viaja el dato', function () {
    $absent = [
        'history' => fn ($page) => $page->missing('entries'),
        'photos' => fn ($page) => $page->missing('photos'),
        'invoices' => fn ($page) => $page->missing('documents'),
        'documents' => fn ($page) => $page->missing('documents'),
        'expenses' => fn ($page) => $page->missing('expenses'),
        'private' => fn ($page) => $page->where('vehicle.plate', '12•• •BC')->missing('vehicle.vin'),
        'issues' => fn ($page) => $page->missing('issues'),
        'alerts' => fn ($page) => $page->missing('alerts'),
        'km' => fn ($page) => $page->missing('kmTimeline')->missing('vehicle.current_km'),
    ];

    $present = [
        'history' => fn ($page) => $page->has('entries', 1)->where('entries.0.title', 'Cambio de aceite'),
        'photos' => fn ($page) => $page->has('photos', 1),
        'invoices' => fn ($page) => $page->has('documents', 1)->where('documents.0.type', 'factura'),
        'documents' => fn ($page) => $page->has('documents', 1)->where('documents.0.type', 'itv'),
        'expenses' => fn ($page) => $page->has('expenses', 1)->where('expenses.0.amount', '1234.56'),
        'private' => fn ($page) => $page->where('vehicle.plate', '1234ABC')->where('vehicle.vin', 'WVWZZZ1KZAW000001'),
        'issues' => fn ($page) => $page->has('issues', 1),
        'alerts' => fn ($page) => expect($page->toArray()['props']['alerts'])->not->toBeEmpty(),
        'km' => fn ($page) => $page->where('vehicle.current_km', 50000)->where('kmTimeline', fn ($timeline) => count($timeline['readings']) >= 2),
    ];

    foreach (array_keys($absent) as $permission) {
        setMemberPermissions($this->member, []);
        actingAs($this->guest)->get(route('shared.vehicles.show', $this->vehicle))
            ->assertOk()
            ->assertInertia($absent[$permission]);

        setMemberPermissions($this->member, [$permission => true]);
        actingAs($this->guest)->get(route('shared.vehicles.show', $this->vehicle))
            ->assertOk()
            ->assertInertia($present[$permission]);
    }
});

test('el historial con facturas y gastos enseña enlace de factura y coste solo con esos permisos', function () {
    setMemberPermissions($this->member, ['history' => true, 'invoices' => true, 'expenses' => true]);

    actingAs($this->guest)->get(route('shared.vehicles.show', $this->vehicle))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('entries.0.invoice_url', route('shared.vehicles.invoice', [$this->vehicle, $this->entry]))
            ->where('entries.0.cost', '9876.54'));

    setMemberPermissions($this->member, ['history' => true]);

    actingAs($this->guest)->get(route('shared.vehicles.show', $this->vehicle))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->missing('entries.0.invoice_url')
            ->missing('entries.0.cost'));
});

test('cada permiso de hacer funciona con permiso y da 403 sin el', function () {
    $cases = [
        'update_km' => fn () => actingAs($this->guest)->post(route('shared.vehicles.km.store', $this->vehicle), [
            'km' => 50500,
            'recorded_at' => now()->toDateString(),
        ]),
        'add_maintenance' => fn () => actingAs($this->guest)->post(route('shared.vehicles.maintenance.store', $this->vehicle), [
            'type' => 'aceite',
            'title' => 'Cambio en casa',
            'km_at_service' => 50500,
            'service_date' => now()->toDateString(),
        ]),
        'add_issues' => fn () => actingAs($this->guest)->post(route('shared.vehicles.issues.store', $this->vehicle), [
            'title' => 'Ruido nuevo',
            'reported_date' => now()->toDateString(),
            'km' => 50500,
        ]),
    ];

    foreach ($cases as $permission => $call) {
        setMemberPermissions($this->member, []);
        $call()->assertForbidden();

        setMemberPermissions($this->member, [$permission => true]);
        $call()->assertRedirect()->assertSessionHasNoErrors();
    }

    expect($this->vehicle->fresh()->current_km)->toBe(50500)
        ->and(MaintenanceEntry::where('vehicle_id', $this->vehicle->id)->count())->toBe(2)
        ->and($this->vehicle->issues()->where('title', 'Ruido nuevo')->exists())->toBeTrue();
});

test('el invitado no puede cambiar permisos, compartir, transferir ni borrar el coche', function () {
    actingAs($this->guest)->put(route('vehicles.members.update', [$this->vehicle, $this->member]), ['preset' => 'casa'])->assertForbidden();
    actingAs($this->guest)->post(route('vehicles.share-links.store', $this->vehicle), ['name' => 'Mío'])->assertForbidden();
    actingAs($this->guest)->delete(route('vehicles.destroy', $this->vehicle))->assertForbidden();
    actingAs($this->guest)->post(route('vehicles.transfer.store', $this->vehicle), ['include_invoices' => true])->assertForbidden();
});

test('las descargas del invitado comprueban permiso y que el recurso sea de su coche', function () {
    setMemberPermissions($this->member, ['invoices' => true, 'documents' => true, 'photos' => true, 'history' => true]);

    actingAs($this->guest)->get(route('shared.vehicles.invoice', [$this->vehicle, $this->entry]))->assertOk();
    actingAs($this->guest)->get(route('shared.vehicles.document', [$this->vehicle, $this->itvDocument]))->assertOk();
    actingAs($this->guest)->get(route('shared.vehicles.photo', [$this->vehicle, $this->vehiclePhoto]))->assertOk();
    actingAs($this->guest)->get(route('shared.vehicles.job-photo', [$this->vehicle, $this->maintenancePhoto]))->assertOk();

    actingAs($this->guest)->get(route('shared.vehicles.invoice', [$this->vehicle, $this->otherEntry]))->assertNotFound();
    actingAs($this->guest)->get(route('shared.vehicles.document', [$this->vehicle, $this->otherDocument]))->assertNotFound();
    actingAs($this->guest)->get(route('shared.vehicles.photo', [$this->vehicle, $this->otherPhoto]))->assertNotFound();
    actingAs($this->guest)->get(route('shared.vehicles.job-photo', [$this->vehicle, $this->otherMaintenancePhoto]))->assertNotFound();

    setMemberPermissions($this->member, ['history' => true]);

    actingAs($this->guest)->get(route('shared.vehicles.invoice', [$this->vehicle, $this->entry]))->assertForbidden();
    actingAs($this->guest)->get(route('shared.vehicles.document', [$this->vehicle, $this->itvDocument]))->assertForbidden();
    actingAs($this->guest)->get(route('shared.vehicles.photo', [$this->vehicle, $this->vehiclePhoto]))->assertForbidden();
    actingAs($this->guest)->get(route('shared.vehicles.job-photo', [$this->vehicle, $this->maintenancePhoto]))->assertForbidden();

    setMemberPermissions($this->member, ['documents' => true]);
    actingAs($this->guest)->get(route('shared.vehicles.document', [$this->vehicle, $this->invoiceDocument]))->assertForbidden();

    setMemberPermissions($this->member, ['photos' => true]);
    actingAs($this->guest)->get(route('shared.vehicles.job-photo', [$this->vehicle, $this->maintenancePhoto]))->assertForbidden();
});

test('sin permiso de km no viajan los km de trabajos, averias ni gastos', function () {
    $this->vehicle->expenses()->create([
        'category' => 'combustible',
        'amount' => 50,
        'spent_at' => '2026-01-02',
        'km' => 50100,
        'litres' => 30,
    ]);

    setMemberPermissions($this->member, ['history' => true, 'issues' => true, 'expenses' => true]);

    actingAs($this->guest)->get(route('shared.vehicles.show', $this->vehicle))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('entries', 1)
            ->missing('entries.0.km_at_service')
            ->has('issues', 1)
            ->missing('issues.0.km')
            ->has('expenses', 2)
            ->missing('expenses.0.km')
            ->missing('expenses.0.litres'));

    setMemberPermissions($this->member, ['history' => true, 'issues' => true, 'expenses' => true, 'km' => true]);

    actingAs($this->guest)->get(route('shared.vehicles.show', $this->vehicle))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('entries.0.km_at_service', 48000)
            ->where('issues.0.km', 49000)
            ->where('expenses.0.km', 50100)
            ->where('expenses.0.litres', '30.00'));

    $link = makeShareLink($this->vehicle, ['history' => true, 'issues' => true, 'expenses' => true]);

    $this->get(route('public.vehicles.show', $link->token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('entries', 1)
            ->missing('entries.0.km_at_service')
            ->has('issues', 1)
            ->missing('issues.0.km')
            ->has('expenses', 2)
            ->missing('expenses.0.km')
            ->missing('expenses.0.litres')
            ->where('summary', null)
            ->where('kmPerYear', null)
            ->has('kmReadings', 0));

    $link->update(SharePermissions::toColumns(['history' => true, 'issues' => true, 'expenses' => true, 'km' => true], false));

    $this->get(route('public.vehicles.show', $link->token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('entries.0.km_at_service', 48000)
            ->where('issues.0.km', 49000)
            ->where('expenses.0.km', 50100)
            ->where('expenses.0.litres', '30.00')
            ->where('summary.entries', 1)
            ->where('kmReadings', fn ($readings) => count($readings) >= 2));
});

test('la foto de un trabajo exige tambien el permiso de historial en el enlace publico', function () {
    $link = makeShareLink($this->vehicle, ['photos' => true]);

    $this->get(route('public.vehicles.job-photo', [$link->token, $this->maintenancePhoto->id]))->assertNotFound();

    $link->update(SharePermissions::toColumns(['photos' => true, 'history' => true], false));

    $this->get(route('public.vehicles.job-photo', [$link->token, $this->maintenancePhoto->id]))->assertOk();
});

test('al retirar la invitacion dejan de funcionar la ficha y las descargas', function () {
    setMemberPermissions($this->member, ['history' => true, 'invoices' => true, 'documents' => true, 'photos' => true]);

    actingAs($this->owner)->delete(route('vehicles.members.destroy', [$this->vehicle, $this->member]))->assertRedirect();

    actingAs($this->guest)->get(route('shared.vehicles.show', $this->vehicle))->assertForbidden();
    actingAs($this->guest)->get(route('shared.vehicles.invoice', [$this->vehicle, $this->entry]))->assertForbidden();
    actingAs($this->guest)->get(route('shared.vehicles.document', [$this->vehicle, $this->itvDocument]))->assertForbidden();
    actingAs($this->guest)->get(route('shared.vehicles.photo', [$this->vehicle, $this->vehiclePhoto]))->assertForbidden();
});

test('el dueño crea hasta cinco enlaces publicos con nombre y permisos, y los revoca', function () {
    actingAs($this->owner)->post(route('vehicles.share-links.store', $this->vehicle), [
        'name' => 'Para un comprador',
        'permissions' => SharePermissions::LINK_PRESETS['comprador'],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $link = VehicleShareLink::sole();
    expect(strlen($link->token))->toBe(64)
        ->and($link->name)->toBe('Para un comprador')
        ->and($link->can_view_history)->toBeTrue()
        ->and($link->can_view_photos)->toBeTrue()
        ->and($link->can_view_invoices)->toBeFalse();

    for ($i = 0; $i < 4; $i++) {
        actingAs($this->owner)->post(route('vehicles.share-links.store', $this->vehicle), [
            'name' => 'Enlace '.$i,
        ])->assertSessionHasNoErrors();
    }

    actingAs($this->owner)->post(route('vehicles.share-links.store', $this->vehicle), [
        'name' => 'Sexto',
    ])->assertSessionHasErrors('name');

    actingAs($this->owner)->post(route('vehicles.share-links.store', $this->vehicle), [
        'name' => '',
    ])->assertSessionHasErrors('name');

    $this->get(route('public.vehicles.show', $link->token))->assertOk();
    $this->get(route('public.vehicles.invoice', [$link->token, $this->entry->id]))->assertNotFound();

    actingAs($this->owner)->delete(route('vehicles.share-links.destroy', [$this->vehicle, $link]))->assertRedirect();
    expect($link->fresh()->isRevoked())->toBeTrue();

    $this->get(route('public.vehicles.show', $link->token))->assertNotFound();
    $this->get(route('public.vehicles.invoice', [$link->token, $this->entry->id]))->assertNotFound();

    actingAs($this->owner)->post(route('vehicles.share-links.store', $this->vehicle), [
        'name' => 'Sustituto',
    ])->assertSessionHasNoErrors();
});

test('cada permiso de ver de un enlace publico abre solo lo suyo y sin permiso no viaja el dato', function () {
    $absent = [
        'history' => fn ($page) => $page->has('entries', 0),
        'photos' => fn ($page) => $page->has('photos', 0),
        'invoices' => fn ($page) => $page->missing('documents'),
        'documents' => fn ($page) => $page->missing('documents'),
        'expenses' => fn ($page) => $page->missing('expenses'),
        'private' => fn ($page) => $page->where('vehicle.plate', '12•• •BC')->missing('vehicle.vin'),
        'issues' => fn ($page) => $page->missing('issues'),
        'alerts' => fn ($page) => $page->missing('alerts'),
        'km' => fn ($page) => $page->missing('vehicle.current_km')->has('kmReadings', 0),
    ];

    $present = [
        'history' => fn ($page) => $page->has('entries', 1)->where('entries.0.title', 'Cambio de aceite'),
        'photos' => fn ($page) => $page->has('photos', 1),
        'invoices' => fn ($page) => $page->has('documents', 1)->where('documents.0.type', 'factura'),
        'documents' => fn ($page) => $page->has('documents', 1)->where('documents.0.type', 'itv'),
        'expenses' => fn ($page) => $page->has('expenses', 1)->where('expenses.0.amount', '1234.56'),
        'private' => fn ($page) => $page->where('vehicle.plate', '1234ABC')->where('vehicle.vin', 'WVWZZZ1KZAW000001'),
        'issues' => fn ($page) => $page->has('issues', 1),
        'alerts' => fn ($page) => expect($page->toArray()['props']['alerts'])->not->toBeEmpty(),
        'km' => fn ($page) => $page->where('vehicle.current_km', 50000)->where('kmReadings', fn ($readings) => count($readings) >= 2),
    ];

    foreach (array_keys($absent) as $permission) {
        $link = makeShareLink($this->vehicle, [$permission => true]);

        $this->get(route('public.vehicles.show', $link->token))
            ->assertOk()
            ->assertInertia($present[$permission]);

        $link->update(SharePermissions::toColumns([], false));

        $this->get(route('public.vehicles.show', $link->token))
            ->assertOk()
            ->assertInertia($absent[$permission]);
    }
});

test('el preset para un comprador no enseña facturas, documentos, precios ni datos privados', function () {
    $link = makeShareLink($this->vehicle, SharePermissions::LINK_PRESETS['comprador']);

    $this->get(route('public.vehicles.show', $link->token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('vehicle.plate', '12•• •BC')
            ->missing('vehicle.vin')
            ->where('historyShared', true)
            ->has('entries', 1)
            ->where('entries.0.invoice_url', null)
            ->missing('entries.0.cost')
            ->has('photos', 1)
            ->missing('issues')
            ->where('vehicle.current_km', 50000)
            ->missing('documents')
            ->missing('expenses')
            ->missing('alerts'));

    $this->get(route('public.vehicles.invoice', [$link->token, $this->entry->id]))->assertNotFound();
    $this->get(route('public.vehicles.document', [$link->token, $this->itvDocument->id]))->assertNotFound();
    $this->get(route('public.vehicles.document', [$link->token, $this->invoiceDocument->id]))->assertNotFound();
    $this->get(route('public.vehicles.car-photo', [$link->token, $this->vehiclePhoto->id]))->assertOk();
    $this->get(route('public.vehicles.job-photo', [$link->token, $this->maintenancePhoto->id]))->assertOk();
});

test('las descargas publicas comprueban permiso, enlace y que el recurso sea del coche', function () {
    $buyer = makeShareLink($this->vehicle, SharePermissions::LINK_PRESETS['comprador']);
    $full = makeShareLink($this->vehicle, [
        'history' => true, 'photos' => true, 'invoices' => true, 'documents' => true,
        'expenses' => true, 'private' => true, 'issues' => true, 'alerts' => true, 'km' => true,
    ], 'Completo');

    $this->get(route('public.vehicles.invoice', [$buyer->token, $this->entry->id]))->assertNotFound();
    $this->get(route('public.vehicles.invoice', [$full->token, $this->entry->id]))->assertOk();
    $this->get(route('public.vehicles.invoice', [$full->token, $this->otherEntry->id]))->assertNotFound();

    $this->get(route('public.vehicles.document', [$buyer->token, $this->itvDocument->id]))->assertNotFound();
    $this->get(route('public.vehicles.document', [$full->token, $this->itvDocument->id]))->assertOk();
    $this->get(route('public.vehicles.document', [$full->token, $this->otherDocument->id]))->assertNotFound();

    $this->get(route('public.vehicles.car-photo', [$full->token, $this->otherPhoto->id]))->assertNotFound();
    $this->get(route('public.vehicles.job-photo', [$full->token, $this->otherMaintenancePhoto->id]))->assertNotFound();

    $full->update(['revoked_at' => now()]);
    $this->get(route('public.vehicles.invoice', [$full->token, $this->entry->id]))->assertNotFound();
    $this->get(route('public.vehicles.document', [$full->token, $this->itvDocument->id]))->assertNotFound();
    $this->get(route('public.vehicles.car-photo', [$full->token, $this->vehiclePhoto->id]))->assertNotFound();
});

test('la lista de compartidos conmigo tampoco enseña matricula ni km sin permiso', function () {
    setMemberPermissions($this->member, ['history' => true]);

    actingAs($this->guest)->get(route('vehicles.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('sharedVehicles', 1)
            ->where('sharedVehicles.0.plate', '12•• •BC')
            ->missing('sharedVehicles.0.current_km'));

    setMemberPermissions($this->member, ['history' => true, 'private' => true, 'km' => true]);

    actingAs($this->guest)->get(route('vehicles.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('sharedVehicles.0.plate', '1234ABC')
            ->where('sharedVehicles.0.current_km', 50000));
});

test('las paginas de ficha limitan a 60 peticiones por minuto e ip y token', function () {
    $link = makeShareLink($this->vehicle, ['history' => true]);
    $other = makeShareLink($this->vehicle, ['history' => true], 'Otro enlace');

    for ($i = 0; $i < 60; $i++) {
        $this->get(route('public.vehicles.show', $link->token))->assertOk();
    }

    $this->get(route('public.vehicles.show', $link->token))->assertStatus(429);
    $this->get(route('public.vehicles.show', $other->token))->assertOk();
});

test('las descargas publicas permiten 600 peticiones por minuto e ip aunque cambie el token', function () {
    $link = makeShareLink($this->vehicle, ['photos' => true]);
    $other = makeShareLink($this->vehicle, ['photos' => true], 'Otro enlace');

    for ($i = 0; $i < 300; $i++) {
        $this->get(route('public.vehicles.car-photo', [$link->token, $this->vehiclePhoto->id]))->assertOk();
        $this->get(route('public.vehicles.car-photo', [$other->token, $this->vehiclePhoto->id]))->assertOk();
    }

    $this->get(route('public.vehicles.car-photo', [$link->token, $this->vehiclePhoto->id]))->assertStatus(429);
    $this->get(route('public.vehicles.car-photo', [$other->token, $this->vehiclePhoto->id]))->assertStatus(429);
});

test('el enlace y el QR de siempre siguen enseñando exactamente lo mismo', function () {
    $this->vehicle->update(['share_history' => true, 'share_invoices' => false]);

    $this->get(route('public.vehicles.show', $this->vehicle->qr_token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('vehicle.plate', '12•• •BC')
            ->missing('vehicle.vin')
            ->where('historyShared', true)
            ->has('entries', 1)
            ->where('entries.0.invoice_url', null)
            ->missing('issues')
            ->missing('alerts')
            ->missing('documents')
            ->missing('expenses')
            ->has('photos', 1));

    $this->get(route('public.vehicles.document', [$this->vehicle->qr_token, $this->itvDocument->id]))->assertNotFound();
});
