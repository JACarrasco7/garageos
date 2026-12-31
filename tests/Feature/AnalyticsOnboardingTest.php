<?php

use App\Models\DailyEvent;
use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use App\Support\Analytics;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

function eventTotal(string $event, string $channel = ''): int
{
    return (int) DailyEvent::where('event', $event)->where('channel', $channel)->sum('total');
}

test('la visita a la portada se cuenta sin cookies, ignorando robots conocidos y administradores', function () {
    $this->withHeader('User-Agent', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36')->get('/')->assertOk();
    $this->withHeader('User-Agent', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36')->get('/')->assertOk();
    expect(eventTotal(Analytics::HOME_VISIT))->toBe(2);

    $this->withHeader('User-Agent', 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)')->get('/')->assertOk();
    expect(eventTotal(Analytics::HOME_VISIT))->toBe(2);

    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin'));
    actingAs($admin)->withHeader('User-Agent', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36')->get('/')->assertOk();
    expect(eventTotal(Analytics::HOME_VISIT))->toBe(2);

    $this->assertDatabaseHas('daily_events', ['event' => Analytics::HOME_VISIT, 'day' => now()->toDateString(), 'total' => 2]);
});

test('la portada abre aunque falle la medición', function () {
    DB::shouldReceive('table')->andThrow(new RuntimeException('medición caída'));

    $this->withHeader('User-Agent', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36')->get('/')->assertOk();
});

test('registro, correo verificado, primer coche, primer trabajo, enlace y tema se miden una sola vez', function () {
    // Registro
    $this->post('/register', [
        'name' => 'Nuevo Usuario', 'email' => 'nuevo@example.com', 'password' => 'password',
        'password_confirmation' => 'password', 'gdpr_consent' => '1',
    ])->assertRedirect(route('vehicles.create', absolute: false));
    expect(eventTotal(Analytics::REGISTER))->toBe(1);

    // Correo verificado
    $user = User::factory()->unverified()->create();
    $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['id' => $user->id, 'hash' => sha1($user->email)]);
    actingAs($user)->get($url)->assertRedirect(route('vehicles.create', absolute: false));
    expect(eventTotal(Analytics::EMAIL_VERIFIED))->toBe(1);

    // Primer coche (formulario) y segundo coche no vuelven a contar
    $verified = User::factory()->create();
    $garage = Garage::factory()->create(['user_id' => $verified->id]);
    $payload = ['garage_id' => $garage->id, 'plate' => '1234ABC', 'brand' => 'Seat', 'model' => 'León',
        'year' => 2020, 'fuel_type' => 'gasolina', 'current_km' => 50000];
    actingAs($verified)->post(route('vehicles.store'), $payload)->assertRedirect();
    expect(eventTotal(Analytics::FIRST_VEHICLE, 'formulario'))->toBe(1);
    actingAs($verified)->post(route('vehicles.store'), [...$payload, 'plate' => '5678DEF'])->assertRedirect();
    expect(eventTotal(Analytics::FIRST_VEHICLE, 'formulario'))->toBe(1);

    $vehicle = Vehicle::where('plate', '1234ABC')->sole();

    // Primer trabajo y segundo no vuelven a contar
    $entry = ['type' => 'aceite', 'title' => 'Cambio de aceite', 'km_at_service' => 50100, 'service_date' => today()->toDateString()];
    actingAs($verified)->post(route('maintenance.store', $vehicle), $entry)->assertRedirect();
    expect(eventTotal(Analytics::FIRST_ENTRY))->toBe(1);
    actingAs($verified)->post(route('maintenance.store', $vehicle), [...$entry, 'title' => 'Filtros'])->assertRedirect();
    expect(eventTotal(Analytics::FIRST_ENTRY))->toBe(1);

    // Enlace compartido creado y abierto
    actingAs($verified)->post(route('vehicles.share-links.store', $vehicle), [
        'name' => 'Comprador', 'permissions' => ['history' => true],
    ])->assertRedirect();
    expect(eventTotal(Analytics::SHARE_LINK_CREATED))->toBe(1);

    $token = $vehicle->shareLinks()->sole()->token;
    auth()->logout();
    $this->withHeader('User-Agent', 'Mozilla/5.0 (X11; Linux x86_64)')->get(route('public.vehicles.show', $token))->assertOk();
    $this->withHeader('User-Agent', 'Mozilla/5.0 (X11; Linux x86_64)')->get(route('public.vehicles.show', $token))->assertOk();
    expect(eventTotal(Analytics::SHARE_LINK_OPENED))->toBe(2);

    // Tema publicado
    actingAs($verified)->post(route('community.store'), [
        'category' => 'general', 'title' => 'Primer tema del foro', 'body' => 'Contenido de prueba del tema.',
    ])->assertRedirect();
    expect(eventTotal(Analytics::TOPIC_PUBLISHED))->toBe(1);
});

test('el primer coche guarda por qué vía entró: matrícula, importación o traspaso', function () {
    $byPlate = User::factory()->create();
    $garage = Garage::factory()->create(['user_id' => $byPlate->id]);
    actingAs($byPlate)->post(route('vehicles.store'), [
        'garage_id' => $garage->id, 'plate' => '1111AAA', 'brand' => 'Seat', 'model' => 'Ibiza',
        'year' => 2019, 'fuel_type' => 'gasolina', 'current_km' => 30000, 'data_origin' => ['brand' => 'matricula'],
    ])->assertRedirect();
    expect(eventTotal(Analytics::FIRST_VEHICLE, 'matricula'))->toBe(1);

    $csvUser = User::factory()->create();
    $csv = "Matrícula;Marca;Modelo;Año;Combustible;Kilómetros\n2222BBB;Opel;Corsa;2010;Gasolina;100.000\n";
    actingAs($csvUser)->post(route('vehicles.import.store'), ['file' => UploadedFile::fake()->createWithContent('coches.csv', $csv)])
        ->assertRedirect(route('vehicles.index'));
    expect(eventTotal(Analytics::FIRST_VEHICLE, 'importacion'))->toBe(1);

    $seller = User::factory()->create();
    $vehicle = Vehicle::factory()->create(['garage_id' => Garage::factory()->create(['user_id' => $seller->id])->id]);
    actingAs($seller)->post(route('vehicles.transfer.store', $vehicle), ['include_invoices' => false])->assertRedirect();
    $transfer = $vehicle->transfers()->sole();
    $buyer = User::factory()->create();
    actingAs($buyer)->post(route('transfers.accept', $transfer->token))->assertRedirect(route('vehicles.show', $vehicle));
    expect(eventTotal(Analytics::FIRST_VEHICLE, 'traspaso'))->toBe(1);
});

test('el embudo semanal se ve en el panel de administración y agrupa los eventos de la semana', function () {
    Analytics::record(Analytics::HOME_VISIT);
    Analytics::record(Analytics::HOME_VISIT);
    Analytics::record(Analytics::REGISTER);

    expect(eventTotal(Analytics::HOME_VISIT))->toBe(2)
        ->and(eventTotal(Analytics::REGISTER))->toBe(1);

    $funnel = Analytics::weeklyFunnel();
    expect($funnel)->toHaveCount(8);
    $current = collect($funnel)->last();
    expect($current['events'][Analytics::HOME_VISIT])->toBe(2)
        ->and($current['events'][Analytics::REGISTER])->toBe(1)
        ->and($current['events'][Analytics::FIRST_VEHICLE])->toBe(0);

    $admin = User::factory()->create()->assignRole(Role::findOrCreate('superadmin'));
    actingAs($admin)->get(route('admin.dashboard'))->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Dashboard')
            ->has('weeklyFunnel', 8)
            ->where('weeklyFunnel.7.events.home_visit', 2)
            ->where('funnelLabels.home_visit', 'Visitas a la portada')
            ->where('vehicleChannels.matricula', 'Por matrícula'));
});

test('el inicio muestra tres pasos que desaparecen al completarse', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($user))->create(['is_active' => true, 'current_km' => 90000]);

    actingAs($user)->get(route('dashboard'))->assertOk()->assertInertia(fn ($page) => $page
        ->where('firstSteps.done', ['vehicle' => true, 'maintenance' => false, 'share' => false]));

    $vehicle->maintenanceEntries()->create([
        'type' => 'aceite', 'title' => 'Aceite', 'service_date' => today(), 'km_at_service' => 90000,
    ]);
    actingAs($user)->get(route('dashboard'))->assertOk()->assertInertia(fn ($page) => $page
        ->where('firstSteps.done', ['vehicle' => true, 'maintenance' => true, 'share' => false]));

    $vehicle->update(['share_history' => true]);
    actingAs($user)->get(route('dashboard'))->assertOk()->assertInertia(fn ($page) => $page->where('firstSteps', null));
});

test('tras verificar el correo, quien ya tiene coche vuelve al inicio con el aviso de verificado', function () {
    $user = User::factory()->unverified()->create();
    Vehicle::factory()->for(Garage::factory()->for($user))->create(['is_active' => true]);

    $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['id' => $user->id, 'hash' => sha1($user->email)]);
    $this->actingAs($user)->get($url)->assertRedirect(route('dashboard', absolute: false).'?verified=1');
});
