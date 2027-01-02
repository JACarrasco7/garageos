<?php

use App\Models\User;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Documents\Models\Document;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\MaintenancePhoto;
use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopReview;
use App\Modules\Marketplace\Models\MarketplaceListing;
use App\Modules\Messaging\Models\Conversation;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleMember;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Modules\Vehicle\Models\VehicleShareLink;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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

test('los garajes no hacen una consulta por cada coche ni por cada garaje', function () {
    $user = User::factory()->create();
    $garage = Garage::factory()->create(['user_id' => $user->id]);
    Vehicle::factory()->create(['garage_id' => $garage->id]);

    queryCountFor(fn () => actingAs($user)->get(route('garages.index')));
    queryCountFor(fn () => actingAs($user)->get(route('garages.show', $garage)));
    $indexBaseline = queryCountFor(fn () => actingAs($user)->get(route('garages.index')));
    $showBaseline = queryCountFor(fn () => actingAs($user)->get(route('garages.show', $garage)));

    foreach (range(1, 10) as $i) {
        Garage::factory()->create(['user_id' => $user->id, 'name' => "Garaje {$i}"]);
        Vehicle::factory()->create(['garage_id' => $garage->id, 'plate' => "GARAGE{$i}"]);
    }

    expect(queryCountFor(fn () => actingAs($user)->get(route('garages.index'))))->toBe($indexBaseline);
    expect(queryCountFor(fn () => actingAs($user)->get(route('garages.show', $garage))))->toBe($showBaseline);
});

test('el listado de coches no hace una consulta por cada coche ni por cada coche compartido', function () {
    $user = User::factory()->create();
    $garage = Garage::factory()->create(['user_id' => $user->id]);
    $vehicle = Vehicle::factory()->create(['garage_id' => $garage->id, 'plate' => 'LISTA0']);
    VehiclePhoto::create(['vehicle_id' => $vehicle->id, 'file_path' => 'vehicles/0.jpg']);

    $other = User::factory()->create();
    $otherGarage = Garage::factory()->create(['user_id' => $other->id]);
    $shared = Vehicle::factory()->create(['garage_id' => $otherGarage->id, 'plate' => 'COMPARTIDO']);
    VehicleMember::create([
        'vehicle_id' => $shared->id, 'user_id' => $user->id, 'invited_by' => $other->id,
        'token' => Str::random(64), 'expires_at' => now()->addDays(7), 'accepted_at' => now(),
    ]);

    queryCountFor(fn () => actingAs($user)->get(route('vehicles.index')));
    $baseline = queryCountFor(fn () => actingAs($user)->get(route('vehicles.index')));

    foreach (range(1, 10) as $i) {
        $vehicle = Vehicle::factory()->create(['garage_id' => $garage->id, 'plate' => "LISTA{$i}"]);
        VehiclePhoto::create(['vehicle_id' => $vehicle->id, 'file_path' => "vehicles/{$i}.jpg"]);
        $sharedGarage = Garage::factory()->create(['user_id' => $other->id]);
        $shared = Vehicle::factory()->create(['garage_id' => $sharedGarage->id, 'plate' => str_pad((string) $i, 10, '0', STR_PAD_LEFT)]);
        VehicleMember::create([
            'vehicle_id' => $shared->id, 'user_id' => $user->id, 'invited_by' => $other->id,
            'token' => Str::random(64), 'expires_at' => now()->addDays(7), 'accepted_at' => now(),
        ]);
    }

    expect(queryCountFor(fn () => actingAs($user)->get(route('vehicles.index'))))->toBe($baseline);
});

test('la ficha del coche no hace una consulta por cada avería, foto, miembro ni enlace', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($user))->create();

    queryCountFor(fn () => actingAs($user)->get(route('vehicles.show', $vehicle)));
    $baseline = queryCountFor(fn () => actingAs($user)->get(route('vehicles.show', $vehicle)));

    foreach (range(1, 10) as $i) {
        VehicleIssue::create([
            'vehicle_id' => $vehicle->id, 'title' => "Avería {$i}", 'reported_date' => '2026-01-01', 'km' => 1000 + $i,
        ]);
        VehiclePhoto::create(['vehicle_id' => $vehicle->id, 'file_path' => "vehicles/{$i}.jpg"]);
        VehicleMember::create([
            'vehicle_id' => $vehicle->id, 'invited_by' => $user->id, 'token' => Str::random(64),
            'expires_at' => now()->addDays(7),
        ]);
        VehicleShareLink::create([
            'vehicle_id' => $vehicle->id, 'name' => "Enlace {$i}", 'token' => Str::random(64),
        ]);
    }

    expect(queryCountFor(fn () => actingAs($user)->get(route('vehicles.show', $vehicle))))->toBe($baseline);
});

test('el historial no hace una consulta por cada trabajo', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($user))->create();

    $addEntry = function (int $i) use ($user, $vehicle) {
        $workshop = Workshop::create([
            'user_id' => $user->id, 'name' => "Taller {$i}", 'city' => 'Huelva', 'is_verified' => true,
        ]);
        $entry = MaintenanceEntry::create([
            'vehicle_id' => $vehicle->id, 'workshop_id' => $workshop->id, 'type' => 'aceite',
            'title' => "Trabajo {$i}", 'km_at_service' => 1000 + $i, 'service_date' => '2026-01-01',
        ]);
        MaintenancePhoto::create(['maintenance_entry_id' => $entry->id, 'file_path' => "maintenance/{$i}.jpg"]);
    };

    $addEntry(0);
    queryCountFor(fn () => actingAs($user)->get(route('maintenance.vehicle.index', $vehicle)));
    queryCountFor(fn () => actingAs($user)->get(route('maintenance.index')));
    $vehicleBaseline = queryCountFor(fn () => actingAs($user)->get(route('maintenance.vehicle.index', $vehicle)));
    $allBaseline = queryCountFor(fn () => actingAs($user)->get(route('maintenance.index')));

    foreach (range(1, 10) as $i) {
        $addEntry($i);
    }

    expect(queryCountFor(fn () => actingAs($user)->get(route('maintenance.vehicle.index', $vehicle))))->toBe($vehicleBaseline);
    expect(queryCountFor(fn () => actingAs($user)->get(route('maintenance.index'))))->toBe($allBaseline);
});

test('los avisos no hacen una consulta por cada aviso ni por cada recordatorio', function () {
    $user = User::factory()->create();
    $garage = Garage::factory()->create(['user_id' => $user->id]);
    $vehicle = Vehicle::factory()->create(['garage_id' => $garage->id, 'plate' => 'AVISOS0']);

    $addAlert = function (int $i) use ($user, $garage) {
        $vehicle = Vehicle::factory()->create(['garage_id' => $garage->id, 'plate' => "AVISO{$i}"]);
        AlertRule::create([
            'vehicle_id' => $vehicle->id, 'type' => 'seguro', 'trigger_date' => now()->addDays(5),
            'advance_days' => 30, 'advance_km' => 1000, 'is_active' => true,
        ]);
        Notification::create([
            'user_id' => $user->id, 'vehicle_id' => $vehicle->id, 'type' => 'itv',
            'title' => "Aviso {$i}", 'body' => 'Vence pronto', 'channel' => 'in_app',
        ]);
    };

    $addAlert(0);
    queryCountFor(fn () => actingAs($user)->get(route('alerts.index')));
    $baseline = queryCountFor(fn () => actingAs($user)->get(route('alerts.index')));

    foreach (range(1, 10) as $i) {
        $addAlert($i);
    }

    expect(queryCountFor(fn () => actingAs($user)->get(route('alerts.index'))))->toBe($baseline);
});

test('los mensajes no hacen una consulta por cada conversación ni por cada mensaje', function () {
    $seller = User::factory()->create();
    $buyer = User::factory()->create();
    $listing = MarketplaceListing::create([
        'user_id' => $seller->id, 'title' => 'Seat León', 'description' => 'Texto', 'price' => 9000,
        'location_city' => 'Huelva', 'location_region' => 'Huelva', 'status' => 'active', 'expires_at' => now()->addDay(),
    ]);

    $addConversation = function (int $i) use ($buyer, $seller, $listing) {
        $conversation = Conversation::create([
            'buyer_id' => $buyer->id, 'seller_id' => $seller->id, 'listing_id' => $listing->id,
            'subject' => "Charla {$i}", 'status' => 'active', 'last_message_at' => now(),
        ]);
        $conversation->messages()->create([
            'sender_id' => $buyer->id, 'content' => "Hola {$i}", 'is_read' => false,
        ]);

        return $conversation;
    };

    $first = $addConversation(0);
    queryCountFor(fn () => actingAs($seller)->get(route('messaging.index')));
    queryCountFor(fn () => actingAs($seller)->get(route('messaging.show', $first)));
    $indexBaseline = queryCountFor(fn () => actingAs($seller)->get(route('messaging.index')));
    $showBaseline = queryCountFor(fn () => actingAs($seller)->get(route('messaging.show', $first)));

    foreach (range(1, 10) as $i) {
        $addConversation($i);
        $first->messages()->create(['sender_id' => $buyer->id, 'content' => "Otro {$i}", 'is_read' => false]);
    }

    expect(queryCountFor(fn () => actingAs($seller)->get(route('messaging.index'))))->toBe($indexBaseline);
    expect(queryCountFor(fn () => actingAs($seller)->get(route('messaging.show', $first))))->toBe($showBaseline);
});

test('el tema del foro no hace una consulta por cada respuesta', function () {
    $author = User::factory()->create();
    $topic = ForumTopic::create([
        'user_id' => $author->id, 'category' => 'general', 'title' => 'Tema con respuestas', 'body' => 'Texto',
        'slug' => 'tema-con-respuestas', 'last_activity_at' => now(),
    ]);
    $viewer = User::factory()->create();

    $addReply = function (int $i) use ($topic, $viewer) {
        $replyAuthor = User::factory()->create(['name' => "Autor {$i}"]);
        $vehicle = Vehicle::factory()->for(Garage::factory()->for($replyAuthor))->create(['plate' => "FORO{$i}"]);
        ClubCar::create(['vehicle_id' => $vehicle->id, 'user_id' => $replyAuthor->id, 'body' => 'Mi coche']);
        $reply = $topic->replies()->create(['user_id' => $replyAuthor->id, 'body' => "Respuesta {$i}"]);
        $reply->photos()->create(['file_path' => "forum/{$i}.jpg", 'user_id' => $replyAuthor->id]);
        $reply->helpfulVotes()->create(['user_id' => $viewer->id]);
    };

    $addReply(0);
    queryCountFor(fn () => actingAs($viewer)->get(route('community.show', $topic)));
    $baseline = queryCountFor(fn () => actingAs($viewer)->get(route('community.show', $topic)));

    foreach (range(1, 10) as $i) {
        $addReply($i);
    }

    expect(queryCountFor(fn () => actingAs($viewer)->get(route('community.show', $topic))))->toBe($baseline);
});

test('la ficha del taller no hace una consulta por cada opinión', function () {
    $owner = User::factory()->create();
    $workshop = Workshop::create([
        'user_id' => $owner->id, 'name' => 'Talleres del Sur', 'city' => 'Huelva', 'is_verified' => true,
    ]);
    $viewer = User::factory()->create();

    $addReview = function (int $i) use ($workshop) {
        $customer = User::factory()->create(['name' => "Cliente {$i}"]);
        $vehicle = Vehicle::factory()->for(Garage::factory()->for($customer))->create(['plate' => "TALLER{$i}"]);
        WorkshopReview::create([
            'workshop_id' => $workshop->id, 'user_id' => $customer->id, 'rating' => 5,
            'comment' => "Bien {$i}", 'work_type' => 'aceite', 'vehicle_id' => $vehicle->id, 'cost' => 100,
        ]);
    };

    $addReview(0);
    queryCountFor(fn () => actingAs($viewer)->get(route('workshops.public.show', $workshop)));
    $baseline = queryCountFor(fn () => actingAs($viewer)->get(route('workshops.public.show', $workshop)));

    foreach (range(1, 10) as $i) {
        $addReview($i);
    }

    expect(queryCountFor(fn () => actingAs($viewer)->get(route('workshops.public.show', $workshop))))->toBe($baseline);
});

test('el enlace compartido no hace una consulta por cada trabajo, documento ni gasto', function () {
    $owner = User::factory()->create();
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($owner))->create(['share_history' => true]);
    $link = VehicleShareLink::create([
        'vehicle_id' => $vehicle->id, 'name' => 'Enlace', 'token' => Str::random(64),
        'can_view_history' => true, 'can_view_photos' => true, 'can_view_invoices' => true,
        'can_view_documents' => true, 'can_view_expenses' => true, 'can_view_private' => true,
        'can_view_issues' => true, 'can_view_alerts' => true, 'can_view_km' => true,
    ]);

    $addJob = function (int $i) use ($owner, $vehicle) {
        $workshop = Workshop::create([
            'user_id' => $owner->id, 'name' => "Taller {$i}", 'city' => 'Huelva', 'is_verified' => true,
        ]);
        $document = Document::create([
            'vehicle_id' => $vehicle->id, 'type' => 'factura', 'title' => "Factura {$i}",
            'file_path' => "documents/{$i}.pdf", 'document_date' => '2026-01-01', 'amount' => 100,
        ]);
        $entry = MaintenanceEntry::create([
            'vehicle_id' => $vehicle->id, 'document_id' => $document->id, 'workshop_id' => $workshop->id,
            'type' => 'aceite', 'title' => "Trabajo {$i}", 'km_at_service' => 1000 + $i,
            'service_date' => '2026-01-01', 'cost' => 100, 'is_verified' => true,
        ]);
        MaintenancePhoto::create(['maintenance_entry_id' => $entry->id, 'file_path' => "maintenance/{$i}.jpg"]);
        $vehicle->expenses()->create([
            'category' => 'combustible', 'amount' => 50, 'spent_at' => '2026-01-01', 'km' => 1000 + $i,
        ]);
        VehicleIssue::create([
            'vehicle_id' => $vehicle->id, 'title' => "Avería {$i}", 'reported_date' => '2026-01-01', 'km' => 1000 + $i,
        ]);
        $vehicle->kmHistory()->create(['km' => 1000 + $i, 'recorded_at' => '2026-01-01', 'source' => 'manual']);
        VehiclePhoto::create(['vehicle_id' => $vehicle->id, 'file_path' => "vehicles/{$i}.jpg"]);
        AlertRule::create([
            'vehicle_id' => $vehicle->id, 'type' => 'seguro', 'trigger_date' => now()->addDays(5),
            'advance_days' => 30, 'advance_km' => 1000, 'is_active' => true,
        ]);
    };

    $addJob(0);
    queryCountFor(fn () => $this->get(route('public.vehicles.show', $link->token)));
    $baseline = queryCountFor(fn () => $this->get(route('public.vehicles.show', $link->token)));

    foreach (range(1, 10) as $i) {
        $addJob($i);
    }

    expect(queryCountFor(fn () => $this->get(route('public.vehicles.show', $link->token))))->toBe($baseline);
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
