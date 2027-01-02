<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Actions\GenerateVehicleReportAction;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleMember;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Modules\Vehicle\Models\VehicleShareLink;
use App\Modules\Vehicle\Support\SharePermissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');

    $this->owner = User::factory()->create();
    $this->guest = User::factory()->create();

    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->owner))->create([
        'brand' => 'Seat',
        'model' => 'León',
        'year' => 2020,
        'plate' => '1234ABC',
        'vin' => 'WVWZZZ1KZAW000001',
        'current_km' => 50000,
        'share_history' => true,
    ]);

    $this->issue = $this->vehicle->issues()->create([
        'title' => 'Ruido abierto',
        'description' => 'Chirrido',
        'reported_date' => '2026-02-01',
        'km' => 49000,
    ]);
});

function publicLink(Vehicle $vehicle, array $permissions): VehicleShareLink
{
    return $vehicle->shareLinks()->create([
        'name' => 'Comprador',
        'token' => Str::random(64),
        ...SharePermissions::toColumns($permissions, false),
    ]);
}

test('F4: el enlace del comprador oculta la matrícula completa y el bastidor por defecto', function () {
    get(route('public.vehicles.show', $this->vehicle->qr_token))
        ->assertOk()
        ->assertDontSee('1234ABC')
        ->assertInertia(fn ($page) => $page
            ->where('vehicle.plate', '12•• •BC')
            ->missing('vehicle.vin'));

    getJson(route('api.vehicles.show', $this->vehicle->qr_token))
        ->assertOk()
        ->assertJsonPath('plate', '12•• •BC')
        ->assertJsonMissingPath('vin');

    $report = app(GenerateVehicleReportAction::class);
    expect($report->viewData($this->vehicle)['plate'])->toBe('12•• •BC');

    $pdf = actingAs($this->owner)->get(route('vehicles.report', $this->vehicle))->assertOk();
    expect($pdf->headers->get('content-disposition'))->not->toContain('1234ABC');
});

test('F4: la matrícula y el bastidor completos solo salen si el dueño marca la opción', function () {
    actingAs($this->owner)
        ->put(route('vehicles.share.update', $this->vehicle), ['share_private' => true])
        ->assertSessionHasNoErrors();

    expect($this->vehicle->fresh()->share_private)->toBeTrue();

    get(route('public.vehicles.show', $this->vehicle->qr_token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('vehicle.plate', '1234ABC')
            ->where('vehicle.vin', 'WVWZZZ1KZAW000001'));

    getJson(route('api.vehicles.show', $this->vehicle->qr_token))
        ->assertOk()
        ->assertJsonPath('plate', '1234ABC')
        ->assertJsonPath('vin', 'WVWZZZ1KZAW000001');

    expect(app(GenerateVehicleReportAction::class)->viewData($this->vehicle->fresh())['plate'])->toBe('1234ABC');
});

test('F4: un enlace con nombre tampoco enseña la matrícula completa sin marcarlo', function () {
    $link = publicLink($this->vehicle, ['history' => true]);

    get(route('public.vehicles.show', $link->token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('vehicle.plate', '12•• •BC')->missing('vehicle.vin'));

    $link->update(SharePermissions::toColumns(['history' => true, 'private' => true], false));

    get(route('public.vehicles.show', $link->token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('vehicle.plate', '1234ABC')
            ->where('vehicle.vin', 'WVWZZZ1KZAW000001'));
});

test('S4: las averías vienen apagadas por defecto en todos los enlaces y con casilla explícita', function () {
    expect(SharePermissions::LINK_PRESETS['comprador']['issues'])->toBeFalse()
        ->and(SharePermissions::forLink([])['issues'])->toBeFalse();

    get(route('public.vehicles.show', $this->vehicle->qr_token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->missing('issues'));

    $link = publicLink($this->vehicle, SharePermissions::forLink([]));

    get(route('public.vehicles.show', $link->token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->missing('issues'));

    actingAs($this->owner)
        ->put(route('vehicles.share.update', $this->vehicle), ['share_issues' => true])
        ->assertSessionHasNoErrors();

    get(route('public.vehicles.show', $this->vehicle->qr_token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('issues', 1));

    $link->update(SharePermissions::toColumns(['issues' => true], false));

    get(route('public.vehicles.show', $link->token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('issues', 1));
});

test('F7: el invitado no recibe fotos privadas del coche', function () {
    Storage::disk('public')->put('vehicles/1/photos/ok.jpg', 'ok');
    Storage::disk('local')->put('vehicles/1/photos/averia.jpg', 'privada');

    $publicPhoto = VehiclePhoto::factory()->create([
        'vehicle_id' => $this->vehicle->id,
        'category' => 'principal',
        'file_path' => 'vehicles/1/photos/ok.jpg',
    ]);
    $privatePhoto = VehiclePhoto::factory()->create([
        'vehicle_id' => $this->vehicle->id,
        'category' => 'averia',
        'file_path' => 'vehicles/1/photos/averia.jpg',
    ]);

    VehicleMember::create([
        'vehicle_id' => $this->vehicle->id,
        'user_id' => $this->guest->id,
        'invited_by' => $this->owner->id,
        'token' => Str::random(64),
        'expires_at' => now()->addDays(VehicleMember::DAYS_VALID),
        'accepted_at' => now(),
        'can_view_history' => true,
        'can_view_photos' => true,
    ]);

    actingAs($this->guest)->get(route('shared.vehicles.show', $this->vehicle))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('photos', 1)
            ->where('photos.0.id', $publicPhoto->id));

    actingAs($this->guest)->get(route('shared.vehicles.photo', [$this->vehicle, $privatePhoto]))->assertNotFound();
});

test('F7: un enlace publico con fotos activadas no ensena ni sirve las fotos privadas', function () {
    Storage::disk('public')->put('vehicles/1/photos/ok.jpg', 'ok');
    Storage::disk('local')->put('vehicles/1/photos/averia.jpg', 'privada');

    $publicPhoto = VehiclePhoto::factory()->create([
        'vehicle_id' => $this->vehicle->id,
        'category' => 'principal',
        'file_path' => 'vehicles/1/photos/ok.jpg',
    ]);
    $privatePhoto = VehiclePhoto::factory()->create([
        'vehicle_id' => $this->vehicle->id,
        'category' => 'averia',
        'file_path' => 'vehicles/1/photos/averia.jpg',
    ]);

    $link = publicLink($this->vehicle, ['photos' => true]);

    get(route('public.vehicles.show', $link->token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('photos', 1)
            ->where('photos.0.url', route('public.vehicles.car-photo', [$link->token, $publicPhoto->id])));

    get(route('public.vehicles.car-photo', [$link->token, $publicPhoto->id]))->assertOk();
    get(route('public.vehicles.car-photo', [$link->token, $privatePhoto->id]))->assertNotFound();
});

test('F5: el dueño puede apagar y encender el enlace principal', function () {
    expect($this->vehicle->fresh()->share_enabled)->toBeTrue();

    actingAs($this->owner)
        ->put(route('vehicles.share.update', $this->vehicle), ['share_enabled' => false])
        ->assertSessionHasNoErrors();

    expect($this->vehicle->fresh()->share_enabled)->toBeFalse();

    get(route('public.vehicles.show', $this->vehicle->qr_token))->assertNotFound();
    getJson(route('api.vehicles.show', $this->vehicle->qr_token))->assertNotFound();

    actingAs($this->owner)->get(route('vehicles.show', $this->vehicle))
        ->assertInertia(fn ($page) => $page->where('vehicle.share_enabled', false));

    actingAs($this->owner)
        ->put(route('vehicles.share.update', $this->vehicle), ['share_enabled' => true])
        ->assertSessionHasNoErrors();

    get(route('public.vehicles.show', $this->vehicle->qr_token))->assertOk();
});

test('F5/M4: el enlace principal admite caducidad opcional y deja de funcionar al pasar la fecha', function () {
    actingAs($this->owner)
        ->put(route('vehicles.share.update', $this->vehicle), ['share_expires_at' => today()->subDay()->toDateString()])
        ->assertSessionHasErrors('share_expires_at');

    $tomorrow = today()->addDay()->toDateString();

    actingAs($this->owner)
        ->put(route('vehicles.share.update', $this->vehicle), ['share_expires_at' => $tomorrow])
        ->assertSessionHasNoErrors();

    expect($this->vehicle->fresh()->share_expires_at->toDateString())->toBe($tomorrow);
    get(route('public.vehicles.show', $this->vehicle->qr_token))->assertOk();

    $this->vehicle->update(['share_expires_at' => today()->subDay()]);
    get(route('public.vehicles.show', $this->vehicle->qr_token))->assertNotFound();

    actingAs($this->owner)
        ->put(route('vehicles.share.update', $this->vehicle), ['share_expires_at' => null])
        ->assertSessionHasNoErrors();

    get(route('public.vehicles.show', $this->vehicle->qr_token))->assertOk();
});

test('M4: los enlaces ya repartidos siguen funcionando y los caducados no', function () {
    $existing = publicLink($this->vehicle, SharePermissions::forLink([]));
    $expired = publicLink($this->vehicle, SharePermissions::forLink([]));
    $expired->update(['expires_at' => today()->subDay()]);

    get(route('public.vehicles.show', $existing->token))->assertOk();
    get(route('public.vehicles.show', $expired->token))->assertNotFound();
});

test('M5: el contador de visitas y la última visita solo los ve el dueño y no guarda la IP en claro', function () {
    get(route('public.vehicles.show', $this->vehicle->qr_token))->assertOk();
    get(route('public.vehicles.show', $this->vehicle->qr_token))->assertOk();

    expect(DB::table('vehicle_share_visits')->count())->toBe(2);
    expect(json_encode(DB::table('vehicle_share_visits')->get()))->not->toContain('127.0.0.1');

    get(route('public.vehicles.show', $this->vehicle->qr_token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->missing('shareStats'));

    actingAs($this->owner)->get(route('vehicles.show', $this->vehicle))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('shareStats.visits', 3)
            ->whereType('shareStats.last_visited_at', 'string'));

    $stranger = User::factory()->create();
    actingAs($stranger)->get(route('vehicles.show', $this->vehicle))->assertForbidden();
});

test('M5: un enlace con nombre también cuenta sus visitas para el dueño', function () {
    $link = publicLink($this->vehicle, ['history' => true]);

    get(route('public.vehicles.show', $link->token))->assertOk();

    actingAs($this->owner)->get(route('vehicles.show', $this->vehicle))
        ->assertInertia(fn ($page) => $page
            ->where('shareLinks.0.visits', 1)
            ->whereType('shareLinks.0.last_visited_at', 'string'));
});

test('F6/M6: la ficha resume lo marcado, copia texto para Wallapop/Coches.net y descarga el QR', function () {
    $show = file_get_contents(resource_path('js/Pages/Vehicle/Show.vue'));

    expect($show)
        ->toContain('Wallapop/Coches.net')
        ->toContain('Descargar QR')
        ->toContain('shareSummary')
        ->toContain('props.vehicle.share_itv')
        ->toContain('props.vehicle.share_issues')
        ->toContain('share_enabled')
        ->toContain('share_expires_at')
        ->toContain('share_private')
        ->toContain('shareStats');
});

test('el contador de visitas no cuenta al dueño ni a los robots que enseñan la vista previa', function () {
    $link = publicLink($this->vehicle, ['history' => true]);

    $bots = [
        'WhatsApp/2.23.20.0 A',
        'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)',
        'TelegramBot (like TwitterBot)',
        'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
        'Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)',
    ];

    foreach ($bots as $agent) {
        get(route('public.vehicles.show', $link->token), ['User-Agent' => $agent])->assertOk();
    }

    actingAs($this->owner)->get(route('public.vehicles.show', $link->token))->assertOk();

    expect(DB::table('vehicle_share_visits')->count())->toBe(0);

    auth()->logout();
    get(route('public.vehicles.show', $link->token), [
        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120.0 Safari/537.36',
    ])->assertOk();

    expect(DB::table('vehicle_share_visits')->count())->toBe(1);
});
