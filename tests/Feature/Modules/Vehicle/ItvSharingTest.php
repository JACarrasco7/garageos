<?php

use App\Models\User;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Actions\GenerateVehicleReportAction;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleMember;
use App\Modules\Vehicle\Models\VehicleShareLink;
use App\Modules\Vehicle\Support\SharePermissions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\getJson;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');

    $this->owner = User::factory()->create();
    $this->guest = User::factory()->create();
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->owner))->create([
        'brand' => 'Seat', 'model' => 'LeÃ³n', 'plate' => '4321ZXZ', 'vin' => 'WVWZZZ1KZAW000999',
        'share_history' => true, 'current_km' => 50000,
    ]);
    Storage::disk('local')->put('documents/itv.pdf', 'itv');
    $this->document = $this->vehicle->documents()->create([
        'type' => 'itv', 'title' => 'Informe ITV', 'file_path' => 'documents/itv.pdf',
        'file_size' => 3, 'mime_type' => 'application/pdf',
        'document_date' => '2026-06-01', 'expiry_date' => '2027-06-01',
    ]);
});

test('S5: el enlace web enseña cilindrada y potencia, pero el bastidor y la ficha de la API solo salen con permiso privado', function () {
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($this->owner))->create([
        'brand' => 'Seat', 'model' => 'Leon', 'year' => 2020, 'plate' => '4321ZXZ', 'vin' => 'WVWZZZ1KZAW000777',
        'share_history' => true, 'share_itv' => true, 'current_km' => 50000,
    ]);
    $vehicle->specs()->create(['engine_cc' => 1896, 'power_hp' => 105, 'technical_variant' => 'dato interno']);
    $link = VehicleShareLink::create([
        'vehicle_id' => $vehicle->id, 'name' => 'Comprador', 'token' => Str::random(64),
        'can_view_history' => true, 'can_view_photos' => true, 'can_view_documents' => false,
        'can_view_invoices' => false, 'can_view_private' => false,
    ]);

    $this->get(route('public.vehicles.show', $link->token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('vehicle.engine_cc', 1896)
            ->where('vehicle.power_hp', 105)
            ->missing('vehicle.vin')
            ->missing('vehicle.technical_variant')
            ->where('vehicle.plate', SharePermissions::maskPlate('4321ZXZ')));

    $data = getJson(route('api.vehicles.show', $link->token))->assertOk()->json();

    expect($data['specs'])->toBeNull()
        ->and($data)->not->toHaveKey('vin')
        ->and($data['plate'])->toBe(SharePermissions::maskPlate('4321ZXZ'));

    $link->update(['can_view_private' => true]);

    $this->get(route('public.vehicles.show', $link->token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('vehicle.engine_cc', 1896)
            ->where('vehicle.power_hp', 105)
            ->where('vehicle.vin', 'WVWZZZ1KZAW000777'));

    expect(getJson(route('api.vehicles.show', $link->token))->assertOk()->json('specs'))
        ->toBe(['engine_cc' => 1896, 'power_hp' => 105]);
});

test('la ITV no sale en la pÃ¡gina compartida ni en el PDF si el dueÃ±o no la incluye', function () {
    $this->get(route('public.vehicles.show', $this->vehicle->qr_token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->missing('itv')
            ->where('vehicle.itv_expiry', null));

    expect(app(GenerateVehicleReportAction::class)->viewData($this->vehicle)['itv'])->toBeNull();
});

test('el dueÃ±o incluye la ITV en el enlace y en el PDF, pero el documento sigue sin permiso', function () {
    actingAs($this->owner)
        ->put(route('vehicles.share.update', $this->vehicle), ['share_history' => true, 'share_invoices' => false, 'share_itv' => true])
        ->assertSessionHasNoErrors();

    expect($this->vehicle->fresh()->share_itv)->toBeTrue();

    $this->get(route('public.vehicles.show', $this->vehicle->qr_token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('vehicle.itv_expiry', '2027-06-01')
            ->where('itv.next_date', '2027-06-01')
            ->where('itv.status_label', 'Vigente')
            ->missing('documents'));

    $this->get(route('public.vehicles.document', [$this->vehicle->qr_token, $this->document->id]))->assertNotFound();
    $this->vehicle->refresh();
    expect(app(GenerateVehicleReportAction::class)->viewData($this->vehicle)['itv']['next_date'])->toBe('2027-06-01');
});

test('un enlace de comprador con ITV incluida no abre el documento de ITV', function () {
    $this->vehicle->update(['share_itv' => true]);
    $link = VehicleShareLink::create([
        'vehicle_id' => $this->vehicle->id, 'name' => 'Comprador', 'token' => Str::random(64),
        'can_view_history' => true, 'can_view_photos' => true, 'can_view_documents' => false, 'can_view_invoices' => false,
    ]);

    $this->get(route('public.vehicles.show', $link->token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('itv.next_date', '2027-06-01')
            ->missing('documents'));

    $this->get(route('public.vehicles.document', [$link->token, $this->document->id]))->assertNotFound();
});

test('la persona de casa ve la ITV solo si el dueÃ±o la incluye y nunca el documento sin permiso', function () {
    $member = VehicleMember::create([
        'vehicle_id' => $this->vehicle->id, 'user_id' => $this->guest->id, 'invited_by' => $this->owner->id,
        'token' => Str::random(64), 'expires_at' => now()->addDays(7), 'accepted_at' => now(),
        'can_view_history' => true, 'can_view_documents' => false, 'can_view_alerts' => true,
    ]);

    actingAs($this->guest)->get(route('shared.vehicles.show', $this->vehicle))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->missing('itv'));
    actingAs($this->guest)->get(route('shared.vehicles.document', [$this->vehicle, $this->document]))->assertForbidden();

    $this->vehicle->update(['share_itv' => true]);
    AlertRule::updateOrCreate(['vehicle_id' => $this->vehicle->id, 'type' => 'itv'], ['trigger_date' => '2027-06-01']);

    actingAs($this->guest)->get(route('shared.vehicles.show', $this->vehicle))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('itv.next_date', '2027-06-01')->where('itv.status_label', 'Vigente'));

    $member->update(['can_view_documents' => true]);
    actingAs($this->guest)->get(route('shared.vehicles.document', [$this->vehicle, $this->document]))->assertOk();
});
