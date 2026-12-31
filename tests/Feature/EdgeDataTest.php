<?php

use App\Models\User;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
});

test('un usuario sin nada abre todas sus pantallas sin errores', function () {
    $user = User::factory()->create();

    actingAs($user);

    foreach ([
        route('dashboard'),
        route('vehicles.index'),
        route('vehicles.create'),
        route('maintenance.index'),
        route('documents.index'),
        route('alerts.index'),
        route('alerts.calendar'),
        route('quotes.index'),
        route('quotes.create'),
        route('messaging.index'),
        route('community.index'),
        route('community.activity'),
        route('club.index'),
        route('trips.routes.index'),
        route('trips.meetups.index'),
        route('marketplace.index'),
        route('marketplace.my-listings'),
        route('data-export.index'),
        route('profile.edit'),
        route('workshops.mine'),
    ] as $url) {
        $this->get($url)->assertOk();
    }
});

test('un coche sin motor ni ficha se ve, se comparte y genera su informe', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($user))->create([
        'share_history' => true, 'current_km' => 0,
    ]);
    $vehicle->specs()->delete();

    actingAs($user);

    $this->get(route('vehicles.show', $vehicle))->assertOk();

    $public = $this->get(route('public.vehicles.show', $vehicle->qr_token));
    expect($public->getStatusCode())->toBeLessThan(400);

    expect($this->get(route('vehicles.report', $vehicle))->getStatusCode())->toBe(200);
});

test('textos muy largos y emojis se guardan sin romper la ficha ni el foro', function () {
    $user = User::factory()->create();
    $garage = Garage::factory()->create(['user_id' => $user->id]);
    $emojiTitle = str_repeat('🚗', 75);
    $emojiBody = str_repeat('Texto con emoji 🏎️ y acentos ñ ', 40);

    actingAs($user)->post(route('vehicles.store'), [
        'garage_id' => $garage->id,
        'plate' => '7777EMJ',
        'brand' => 'Seat 🚗',
        'model' => 'León 🏎️',
        'year' => 2020,
        'fuel_type' => 'gasolina',
        'current_km' => 12000,
        'color' => 'Rojo ❤️',
        'commercial_name' => 'FR',
    ])->assertSessionHasNoErrors();

    $vehicle = Vehicle::where('plate', '7777EMJ')->sole();
    $this->get(route('vehicles.show', $vehicle))->assertOk();

    actingAs($user)->post(route('community.store'), [
        'category' => 'general',
        'title' => $emojiTitle,
        'body' => $emojiBody,
    ])->assertSessionHasNoErrors();

    $topic = ForumTopic::where('title', $emojiTitle)->sole();
    $this->get(route('community.show', $topic))->assertOk()
        ->assertInertia(fn ($page) => $page->where('topic.title', $emojiTitle));

    actingAs($user)->post(route('maintenance.store', $vehicle), [
        'type' => 'otro',
        'title' => str_repeat('Trabajo ', 20),
        'description' => str_repeat('Detalle 😀 ', 400),
        'km_at_service' => 12000,
        'service_date' => now()->toDateString(),
        'notes' => str_repeat('Nota 🧾 ', 500),
        'cost' => 1234.56,
    ])->assertSessionHasErrors('title');
});

test('fechas futuras, importes con coma y km enormes se rechazan con un mensaje y no con un error', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($user))->create(['current_km' => 1000]);
    $tomorrow = now()->addDay()->toDateString();

    actingAs($user);

    $this->post(route('vehicles.store'), [
        'plate' => '8888FUT', 'brand' => 'Seat', 'model' => 'León', 'year' => 2020, 'fuel_type' => 'gasolina',
        'current_km' => 999999999999, 'registration_date' => $tomorrow,
    ])->assertSessionHasErrors(['current_km', 'registration_date']);

    $this->post(route('expenses.store', $vehicle), [
        'category' => 'otro', 'amount' => '12,50', 'spent_at' => $tomorrow, 'km' => 999999999999, 'litres' => '3,5',
    ])->assertSessionHasErrors(['amount', 'spent_at', 'km', 'litres']);

    $this->post(route('maintenance.store', $vehicle), [
        'type' => 'aceite', 'title' => 'Aceite', 'km_at_service' => 999999999999, 'service_date' => $tomorrow, 'cost' => '10,25',
    ])->assertSessionHasErrors(['km_at_service', 'service_date', 'cost']);

    expect($vehicle->expenses()->count())->toBe(0)
        ->and(MaintenanceEntry::where('vehicle_id', $vehicle->id)->count())->toBe(0)
        ->and(Vehicle::where('plate', '8888FUT')->exists())->toBeFalse();

    $this->get(route('vehicles.show', $vehicle))->assertOk();
});

test('un coche con un kilometraje enorme pero valido sigue funcionando', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($user))->create([
        'current_km' => 9999999, 'share_history' => true,
    ]);

    actingAs($user);
    $this->get(route('vehicles.show', $vehicle))->assertOk();
    $this->get(route('public.vehicles.show', $vehicle->qr_token))->assertOk();
    $this->get(route('vehicles.report', $vehicle))->assertOk();
});
