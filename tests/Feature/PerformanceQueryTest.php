<?php

use App\Models\User;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Marketplace\Models\MarketplaceListing;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\actingAs;

function queryCountFor(Closure $request): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $response = $request();
    $response->assertOk();
    $count = count(DB::getQueryLog());
    DB::disableQueryLog();

    return $count;
}

test('el inicio no hace una consulta por cada coche', function () {
    $user = User::factory()->create();
    $garage = Garage::factory()->create(['user_id' => $user->id]);
    Vehicle::factory()->create(['garage_id' => $garage->id]);

    $baseline = queryCountFor(fn () => actingAs($user)->get(route('dashboard')));

    foreach (range(1, 50) as $i) {
        Vehicle::factory()->create(['garage_id' => $garage->id, 'plate' => "INICIO{$i}"]);
    }

    expect(queryCountFor(fn () => actingAs($user)->get(route('dashboard'))))->toBe($baseline);
});

test('la ficha del coche no crece con sus trabajos, documentos ni fotos', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($user))->create();

    $baseline = queryCountFor(fn () => actingAs($user)->get(route('vehicles.show', $vehicle)));

    foreach (range(1, 50) as $i) {
        $vehicle->maintenanceEntries()->create([
            'type' => 'aceite', 'title' => "Trabajo {$i}", 'km_at_service' => 1000 + $i, 'service_date' => '2026-01-01',
        ]);
        $vehicle->documents()->create(['type' => 'itv', 'title' => "Doc {$i}", 'file_path' => "documents/{$i}.pdf"]);
        $vehicle->kmHistory()->create(['km' => 1000 + $i, 'recorded_at' => '2026-01-01', 'source' => 'manual']);
        $vehicle->expenses()->create(['category' => 'otro', 'amount' => 10 + $i, 'spent_at' => '2026-01-01', 'km' => 1000 + $i]);
    }

    expect(queryCountFor(fn () => actingAs($user)->get(route('vehicles.show', $vehicle))))->toBeLessThanOrEqual($baseline);
});

test('el foro no hace una consulta por cada tema', function () {
    $user = User::factory()->create();
    $author = User::factory()->create();
    ForumTopic::create([
        'user_id' => $author->id, 'category' => 'general', 'title' => 'Tema 0', 'body' => 'Texto',
        'slug' => 'tema-0', 'last_activity_at' => now(),
    ]);

    $baseline = queryCountFor(fn () => actingAs($user)->get(route('community.index')));

    foreach (range(1, 50) as $i) {
        ForumTopic::create([
            'user_id' => $author->id, 'category' => 'general', 'title' => "Tema {$i}", 'body' => 'Texto',
            'slug' => "tema-{$i}", 'last_activity_at' => now()->subMinutes($i),
        ]);
    }

    expect(queryCountFor(fn () => actingAs($user)->get(route('community.index'))))->toBe($baseline);
});

test('los talleres no hacen una consulta por cada taller', function () {
    $user = User::factory()->create();
    Workshop::create(['user_id' => $user->id, 'name' => 'Taller inicial', 'city' => 'Huelva', 'is_verified' => true]);

    $baseline = queryCountFor(fn () => actingAs($user)->get(route('workshops.public')));

    foreach (range(1, 50) as $i) {
        Workshop::create(['user_id' => $user->id, 'name' => "Taller {$i}", 'city' => 'Huelva', 'is_verified' => true]);
    }

    expect(queryCountFor(fn () => actingAs($user)->get(route('workshops.public'))))->toBe($baseline);
});

test('el club no hace una consulta por cada coche', function () {
    $user = User::factory()->create();
    $garage = Garage::factory()->create(['user_id' => $user->id]);

    $makeCar = function (int $i) use ($user, $garage) {
        $vehicle = Vehicle::factory()->create(['garage_id' => $garage->id, 'plate' => "CLUB{$i}"]);
        ClubCar::create(['vehicle_id' => $vehicle->id, 'user_id' => $user->id, 'body' => "Coche {$i}"]);
    };

    $makeCar(0);
    $baseline = queryCountFor(fn () => actingAs($user)->get(route('club.index')));

    foreach (range(1, 50) as $i) {
        $makeCar($i);
    }

    expect(queryCountFor(fn () => actingAs($user)->get(route('club.index'))))->toBe($baseline);
});

test('los gastos y mis anuncios se paginan', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($user))->create();

    foreach (range(1, 60) as $i) {
        $vehicle->expenses()->create(['category' => 'otro', 'amount' => 10, 'spent_at' => now()->toDateString()]);
    }

    foreach (range(1, 15) as $i) {
        MarketplaceListing::create([
            'user_id' => $user->id, 'vehicle_id' => $vehicle->id, 'title' => "Anuncio {$i}", 'description' => 'Texto',
            'price' => 1000, 'location_city' => 'Huelva', 'location_region' => 'Huelva', 'status' => 'active',
            'expires_at' => now()->addDay(),
        ]);
    }

    actingAs($user)->get(route('expenses.index', $vehicle))
        ->assertInertia(fn ($page) => $page
            ->has('expenses.data', 50)
            ->where('expenses.next_page_url', fn ($url) => is_string($url)));

    actingAs($user)->get(route('marketplace.my-listings'))
        ->assertInertia(fn ($page) => $page
            ->has('listings.data', 12)
            ->where('listings.next_page_url', fn ($url) => is_string($url)));
});
