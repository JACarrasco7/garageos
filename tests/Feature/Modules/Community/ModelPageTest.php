<?php

use App\Models\User;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Guides\Models\Guide;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopReview;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehiclePhoto;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->user = User::factory()->create(['name' => 'María López']);
    $this->owner = User::factory()->create(['name' => 'Ana Ruiz', 'email' => 'ana@example.test']);
});

test('la página del modelo se lee sin sesión y, sin contenido, no se indexa y ofrece abrir un tema con marca y modelo', function () {
    $this->get(route('models.show', ['brand' => 'seat', 'model' => 'leon']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Models/Show')->where('meta.private', true));

    actingAs($this->user)
        ->get(route('models.show', ['brand' => 'seat', 'model' => 'leon']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Models/Show')
            ->where('brand', 'Seat')
            ->where('model', 'Leon')
            ->where('url', route('models.show', ['brand' => 'seat', 'model' => 'leon']))
            ->where('forum_url', route('community.index', ['brand' => 'Seat', 'search' => 'Leon']))
            ->where('meta.title', 'Seat Leon')
            ->where('meta.private', true)
            ->has('topics.data', 0)
            ->has('cars.data', 0)
            ->has('guides.data', 0)
            ->has('workshops.data', 0)
            ->where('start.topics.href', route('community.create', ['brand' => 'Seat', 'model' => 'Leon']))
            ->where('start.guides.href', route('community.create', ['brand' => 'Seat', 'model' => 'Leon']))
            ->where('start.cars.href', route('club.index'))
            ->where('start.workshops.href', route('workshops.public')));

    $this->get(route('community.create', ['brand' => 'Seat', 'model' => 'León']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('initial.brand', 'Seat')
            ->where('initial.model', 'León'));

    $this->get(route('community.create', ['brand' => str_repeat('a', 51)]))->assertSessionHasErrors('brand');

    actingAs($this->user)->get('/modelos/---/leon')->assertNotFound();
});

test('reúne temas resueltos primero, coches del club, guías y talleres del modelo sin enseñar datos privados', function () {
    $garage = Garage::factory()->create(['user_id' => $this->owner->id]);
    $vehicle = Vehicle::factory()->create([
        'garage_id' => $garage->id, 'brand' => 'Seat', 'model' => 'León',
        'plate' => '1234ABC', 'current_km' => 187654, 'is_active' => true,
    ]);
    VehiclePhoto::factory()->create(['vehicle_id' => $vehicle->id, 'category' => 'lateral', 'file_path' => 'vehicles/uno/publica.jpg']);
    VehiclePhoto::factory()->create(['vehicle_id' => $vehicle->id, 'category' => 'averia', 'file_path' => 'vehicles/uno/privada.jpg']);
    $car = ClubCar::create(['vehicle_id' => $vehicle->id, 'user_id' => $this->owner->id, 'body' => 'Mi León de siempre.']);

    $hiddenVehicle = Vehicle::factory()->create([
        'garage_id' => Garage::factory()->create(['user_id' => $this->user->id])->id,
        'brand' => 'Seat', 'model' => 'León', 'is_active' => true,
    ]);
    $hiddenCar = ClubCar::create(['vehicle_id' => $hiddenVehicle->id, 'user_id' => $this->user->id]);
    $hiddenCar->forceFill(['hidden_at' => now()])->save();

    $ibiza = Vehicle::factory()->create([
        'garage_id' => Garage::factory()->create(['user_id' => $this->user->id])->id,
        'brand' => 'Seat', 'model' => 'Ibiza', 'is_active' => true,
    ]);
    ClubCar::create(['vehicle_id' => $ibiza->id, 'user_id' => $this->user->id]);

    $solved = ForumTopic::create([
        'user_id' => $this->owner->id, 'category' => 'averias', 'brand' => 'Seat', 'model' => 'León',
        'title' => 'Tirones resueltos', 'body' => 'El coche temblaba en frío.', 'last_activity_at' => now()->subDay(),
    ]);
    $reply = $solved->replies()->create(['user_id' => $this->user->id, 'body' => 'Era la bobina.']);
    $solved->forceFill(['solution_reply_id' => $reply->id, 'replies_count' => 1])->save();

    $recent = ForumTopic::create([
        'user_id' => $this->owner->id, 'category' => 'mantenimiento', 'brand' => 'Seat', 'model' => 'León',
        'title' => 'Duda del aceite', 'body' => 'Qué aceite lleva este motor.', 'last_activity_at' => now(),
    ]);
    $hiddenTopic = ForumTopic::create([
        'user_id' => $this->owner->id, 'category' => 'general', 'brand' => 'Seat', 'model' => 'León',
        'title' => 'Tema oculto de moderación', 'body' => 'No debe salir.', 'last_activity_at' => now(),
    ]);
    $hiddenTopic->forceFill(['hidden_at' => now()])->save();
    ForumTopic::create([
        'user_id' => $this->owner->id, 'category' => 'general', 'brand' => 'Seat', 'model' => 'Ibiza',
        'title' => 'Tema del Ibiza', 'body' => 'Otro modelo.', 'last_activity_at' => now(),
    ]);

    $guide = Guide::create([
        'title' => 'Problemas conocidos del Seat León', 'slug' => 'problemas-seat-leon',
        'summary' => 'Tirones y ruidos', 'body' => 'Revisa la bobina de encendido.', 'published_at' => now()->subDay(),
    ]);
    Guide::create([
        'title' => 'Borrador del Seat León', 'slug' => 'borrador-seat-leon',
        'summary' => 'Sin publicar', 'body' => 'Todavía no.', 'published_at' => null,
    ]);
    Guide::create([
        'title' => 'Guía del Seat Ibiza', 'slug' => 'guia-seat-ibiza',
        'summary' => 'Otro modelo', 'body' => 'Habla del Ibiza.', 'published_at' => now(),
    ]);

    $workshop = Workshop::factory()->create(['name' => 'Talleres del León', 'city' => 'León', 'province' => 'León', 'is_verified' => true]);
    $draftWorkshop = Workshop::factory()->create(['name' => 'Taller sin publicar', 'is_verified' => false]);
    $unconfirmedWorkshop = Workshop::factory()->create(['name' => 'Taller sin confirmar', 'is_verified' => true]);
    $otherWorkshop = Workshop::factory()->create(['name' => 'Taller del Ibiza', 'is_verified' => true]);

    MaintenanceEntry::create([
        'vehicle_id' => $vehicle->id, 'workshop_id' => $workshop->id, 'type' => 'frenos',
        'title' => 'Cambio de pastillas', 'km_at_service' => 150123, 'service_date' => '2026-01-10',
        'cost' => 345.67, 'notes' => 'nota privada', 'is_verified' => true,
    ]);
    MaintenanceEntry::create([
        'vehicle_id' => $vehicle->id, 'workshop_id' => $unconfirmedWorkshop->id, 'type' => 'aceite',
        'title' => 'Cambio de aceite', 'km_at_service' => 150200, 'service_date' => '2026-02-10',
        'is_verified' => false,
    ]);
    MaintenanceEntry::create([
        'vehicle_id' => $vehicle->id, 'workshop_id' => $draftWorkshop->id, 'type' => 'itv',
        'title' => 'ITV', 'km_at_service' => 150300, 'service_date' => '2026-03-10', 'is_verified' => true,
    ]);
    MaintenanceEntry::create([
        'vehicle_id' => $ibiza->id, 'workshop_id' => $otherWorkshop->id, 'type' => 'frenos',
        'title' => 'Frenos del Ibiza', 'km_at_service' => 90000, 'service_date' => '2026-01-15', 'is_verified' => true,
    ]);

    WorkshopReview::create(['workshop_id' => $workshop->id, 'user_id' => $this->user->id, 'rating' => 5]);
    $hiddenReview = WorkshopReview::create(['workshop_id' => $workshop->id, 'user_id' => $this->owner->id, 'rating' => 1]);
    $hiddenReview->forceFill(['hidden_at' => now()])->save();

    actingAs($this->user)
        ->get(route('models.show', ['brand' => 'seat', 'model' => 'leon']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('brand', 'Seat')
            ->where('model', 'León')
            ->has('topics.data', 2)
            ->where('topics.data.0.id', $solved->id)
            ->where('topics.data.0.solved', true)
            ->where('topics.data.0.author', 'Ana')
            ->where('topics.data.1.id', $recent->id)
            ->has('cars.data', 1)
            ->where('cars.data.0.id', $car->id)
            ->where('cars.data.0.name', 'Seat León')
            ->where('cars.data.0.author', 'Ana')
            ->where('cars.data.0.likes', 0)
            ->where('cars.data.0.photo', fn ($url) => str_contains($url, 'publica.jpg'))
            ->has('guides.data', 1)
            ->where('guides.data.0.slug', $guide->slug)
            ->has('workshops.data', 1)
            ->where('workshops.data.0.name', 'Talleres del León')
            ->where('workshops.data.0.jobs', 1)
            ->where('workshops.data.0.rating', 5)
            ->where('workshops.data.0.reviews_count', 1))
        ->assertDontSee([
            '1234ABC', '187654', '150123', '345.67', 'nota privada', 'Mi León de siempre.',
            'privada.jpg', $this->owner->email, 'Ana Ruiz',
        ]);
});

test('se enlaza desde la ficha del coche y desde el foro, y los botones apuntan a tus coches', function () {
    $vehicle = Vehicle::factory()->create([
        'garage_id' => Garage::factory()->create(['user_id' => $this->user->id])->id,
        'brand' => 'Seat', 'model' => 'León', 'is_active' => true,
    ]);

    actingAs($this->user)->get(route('vehicles.show', $vehicle))
        ->assertInertia(fn ($page) => $page
            ->where('modelPageUrl', route('models.show', ['brand' => 'seat', 'model' => 'leon'])));

    $this->get(route('community.index'))
        ->assertInertia(fn ($page) => $page
            ->where('myModels.0.label', 'Seat León')
            ->where('myModels.0.url', route('models.show', ['brand' => 'seat', 'model' => 'leon'])));

    $topic = ForumTopic::create([
        'user_id' => $this->user->id, 'category' => 'averias', 'brand' => 'Seat', 'model' => 'León',
        'title' => 'Tema con modelo', 'body' => 'Contenido del tema para probar.', 'last_activity_at' => now(),
    ]);
    $this->get(route('community.show', $topic))
        ->assertInertia(fn ($page) => $page
            ->where('topic.model_url', route('models.show', ['brand' => 'seat', 'model' => 'leon'])));

    $withoutModel = ForumTopic::create([
        'user_id' => $this->user->id, 'category' => 'general', 'title' => 'Tema sin modelo',
        'body' => 'Contenido del tema sin modelo.', 'last_activity_at' => now(),
    ]);
    $this->get(route('community.show', $withoutModel))
        ->assertInertia(fn ($page) => $page->where('topic.model_url', null));

    $this->get(route('models.show', ['brand' => 'seat', 'model' => 'leon']))
        ->assertInertia(fn ($page) => $page
            ->where('brand', 'Seat')
            ->where('model', 'León')
            ->where('start.topics.href', route('community.create', ['brand' => 'Seat', 'model' => 'León']))
            ->where('start.cars.href', route('club.edit', $vehicle))
            ->where('start.workshops.href', route('quotes.create', ['vehicle' => $vehicle->id])));
});
