<?php

use App\Models\Contact;
use App\Models\User;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Expenses\Models\VehicleExpense;
use App\Modules\Identity\Models\Garage;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehiclePhoto;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->owner = User::factory()->create(['name' => 'María García López', 'email' => 'maria@example.test']);
    $this->viewer = User::factory()->create(['name' => 'Carlos Ruiz', 'email' => 'carlos@example.test']);
});

test('el perfil pide sesión y un usuario que no existe da 404', function () {
    $this->get(route('profile.show', $this->owner))->assertRedirect(route('login'));
    $this->get(route('profile.show', 999999))->assertRedirect(route('login'));

    actingAs($this->viewer)->get(route('profile.show', 999999))->assertNotFound();
});

test('muestra coches del club, rutas públicas, temas y respuestas solución sin datos privados', function () {
    $garage = Garage::factory()->create(['user_id' => $this->owner->id]);
    $vehicle = Vehicle::factory()->create([
        'garage_id' => $garage->id, 'brand' => 'Seat', 'model' => 'León', 'year' => 2018,
        'plate' => '1234ABC', 'current_km' => 187654, 'purchase_price' => 9999.99, 'is_active' => true,
    ]);
    VehiclePhoto::factory()->create([
        'vehicle_id' => $vehicle->id, 'category' => 'lateral', 'file_path' => 'vehicles/leon/publica.jpg', 'sort_order' => 0,
    ]);
    VehiclePhoto::factory()->create([
        'vehicle_id' => $vehicle->id, 'category' => 'averia', 'file_path' => 'vehicles/leon/privada.jpg', 'sort_order' => 1,
    ]);
    $car = ClubCar::create(['vehicle_id' => $vehicle->id, 'user_id' => $this->owner->id, 'body' => 'Historia larga del coche.']);
    $car->likes()->attach($this->viewer->id);

    VehicleExpense::create([
        'vehicle_id' => $vehicle->id, 'category' => 'combustible', 'amount' => 543.21,
        'spent_at' => '2026-01-10', 'km' => 187654, 'notes' => 'Gasto privado',
    ]);

    $hiddenVehicle = Vehicle::factory()->create([
        'garage_id' => $garage->id, 'brand' => 'Golf', 'model' => 'Oculto', 'is_active' => true,
    ]);
    $hiddenCar = ClubCar::create(['vehicle_id' => $hiddenVehicle->id, 'user_id' => $this->owner->id]);
    $hiddenCar->forceFill(['hidden_at' => now()])->save();

    $otherVehicle = Vehicle::factory()->create([
        'garage_id' => Garage::factory()->create(['user_id' => $this->viewer->id])->id,
        'brand' => 'Ford', 'model' => 'Fiesta', 'is_active' => true,
    ]);
    ClubCar::create(['vehicle_id' => $otherVehicle->id, 'user_id' => $this->viewer->id]);

    $route = TripRoute::create([
        'user_id' => $this->owner->id, 'title' => 'Vuelta a la sierra', 'region' => 'Aracena',
        'description' => 'Ruta bonita.', 'points' => [[37.89, -6.56], [37.87, -6.66], [37.96, -6.75]],
    ]);
    $hiddenRoute = TripRoute::create([
        'user_id' => $this->owner->id, 'title' => 'Ruta oculta', 'region' => 'Huelva',
        'points' => [[37.89, -6.56], [37.87, -6.66]],
    ]);
    $hiddenRoute->forceFill(['hidden_at' => now()])->save();
    TripRoute::create([
        'user_id' => $this->viewer->id, 'title' => 'Ruta ajena', 'region' => 'Sevilla',
        'points' => [[37.39, -5.98], [37.40, -5.99]],
    ]);
    actingAs($this->viewer)->post(route('trips.routes.mark', $route), ['kind' => 'recommended']);

    $topic = ForumTopic::create([
        'user_id' => $this->owner->id, 'category' => 'averias', 'brand' => 'Seat', 'model' => 'León',
        'title' => 'Tirones en frío', 'body' => 'El coche tiembla al arrancar.', 'last_activity_at' => now()->subDay(),
    ]);
    $hiddenTopic = ForumTopic::create([
        'user_id' => $this->owner->id, 'category' => 'general', 'title' => 'Tema oculto',
        'body' => 'No debe salir.', 'last_activity_at' => now(),
    ]);
    $hiddenTopic->forceFill(['hidden_at' => now()])->save();
    ForumTopic::create([
        'user_id' => $this->viewer->id, 'category' => 'general', 'title' => 'Tema ajeno',
        'body' => 'No es del dueño del perfil.', 'last_activity_at' => now(),
    ]);

    $question = ForumTopic::create([
        'user_id' => $this->viewer->id, 'category' => 'averias', 'title' => 'Pregunta resuelta',
        'body' => '¿Qué le pasa al motor?', 'last_activity_at' => now(),
    ]);
    $solution = $question->replies()->create(['user_id' => $this->owner->id, 'body' => 'Era la bobina de encendido.']);
    $question->markSolvedBy($solution);
    $question->replies()->create(['user_id' => $this->owner->id, 'body' => 'Respuesta normal sin premio.']);

    $hiddenQuestion = ForumTopic::create([
        'user_id' => $this->viewer->id, 'category' => 'averias', 'title' => 'Pregunta oculta',
        'body' => 'Tema moderado.', 'last_activity_at' => now(),
    ]);
    $hiddenSolution = $hiddenQuestion->replies()->create(['user_id' => $this->owner->id, 'body' => 'Solución en tema oculto.']);
    $hiddenQuestion->markSolvedBy($hiddenSolution);
    $hiddenQuestion->forceFill(['hidden_at' => now()])->save();

    $hiddenReplyQuestion = ForumTopic::create([
        'user_id' => $this->viewer->id, 'category' => 'averias', 'title' => 'Pregunta con respuesta oculta',
        'body' => 'Tema visible.', 'last_activity_at' => now(),
    ]);
    $hiddenReply = $hiddenReplyQuestion->replies()->create(['user_id' => $this->owner->id, 'body' => 'Respuesta oculta.']);
    DB::table('forum_topics')->where('id', $hiddenReplyQuestion->id)->update(['solution_reply_id' => $hiddenReply->id]);
    DB::table('forum_replies')->where('id', $hiddenReply->id)->update(['hidden_at' => now()]);

    $otherSolutionQuestion = ForumTopic::create([
        'user_id' => $this->owner->id, 'category' => 'general', 'title' => 'Pregunta del dueño',
        'body' => 'Duda de otro.', 'last_activity_at' => now(),
    ]);
    $otherSolution = $otherSolutionQuestion->replies()->create(['user_id' => $this->viewer->id, 'body' => 'La solucionó Carlos.']);
    $otherSolutionQuestion->markSolvedBy($otherSolution);

    Contact::create([
        'user_id' => $this->owner->id, 'phone' => '600111222', 'address' => 'Calle Secreta 12',
        'postal_code' => '39001', 'city' => 'Torrelavega', 'province' => 'Cantabria', 'country' => 'España',
    ]);
    Meetup::create([
        'user_id' => $this->owner->id, 'title' => 'Quedada privada', 'description' => 'Solo asistentes.',
        'place' => 'Plaza Secreta', 'city' => 'Torrelavega', 'starts_at' => now()->addWeek(),
    ]);

    $response = actingAs($this->viewer)->get(route('profile.show', $this->owner))->assertOk();

    $response->assertInertia(fn ($page) => $page
        ->component('Profile/Show')
        ->where('meta.private', true)
        ->where('meta.title', 'María · Perfil')
        ->where('meta.description', 'Coches del club, rutas y respuestas de María en GarageOS.')
        ->where('profile.id', $this->owner->id)
        ->where('profile.name', 'María')
        ->where('profile.hidden', false)
        ->where('profile.mine', false)
        ->where('categories.averias', 'Averías y dudas')
        ->has('cars.data', 1)
        ->where('cars.data.0.id', $car->id)
        ->where('cars.data.0.name', 'Seat León')
        ->where('cars.data.0.year', 2018)
        ->where('cars.data.0.likes', 1)
        ->where('cars.data.0.photo', fn ($url) => str_contains($url, 'publica.jpg'))
        ->has('routes.data', 1)
        ->where('routes.data.0.id', $route->id)
        ->where('routes.data.0.title', 'Vuelta a la sierra')
        ->where('routes.data.0.region', 'Aracena')
        ->where('routes.data.0.recommendations', 1)
        ->missing('routes.data.0.points')
        ->has('topics.data', 2)
        ->where('topics.data.0.id', $otherSolutionQuestion->id)
        ->where('topics.data.1.id', $topic->id)
        ->has('solutions.data', 1)
        ->where('solutions.data.0.id', $solution->id)
        ->where('solutions.data.0.body', 'Era la bobina de encendido.')
        ->where('solutions.data.0.topic.slug', $question->slug));

    $response->assertDontSee([
        '1234ABC', '187654', '9999.99', '543.21', 'Gasto privado', 'Historia larga del coche.',
        'privada.jpg', 'Golf Oculto', 'Ruta oculta', 'Ruta ajena', 'Tema oculto', 'Tema ajeno',
        'Respuesta normal sin premio', 'Solución en tema oculto', 'Respuesta oculta', 'La solucionó Carlos',
        'maria@example.test', '600111222', 'Calle Secreta 12', '39001', 'Torrelavega',
        'Quedada privada', 'Plaza Secreta', '37.89', 'García', 'López',
    ]);
});

test('el dueño puede ocultar su perfil y los demás dejan de verlo', function () {
    expect($this->owner->fresh()->profile_hidden)->toBeFalse();

    actingAs($this->owner)->patch(route('profile.visibility'), ['hidden' => true])->assertSessionHasNoErrors();
    expect($this->owner->fresh()->profile_hidden)->toBeTrue();
    expect($this->viewer->fresh()->profile_hidden)->toBeFalse();

    actingAs($this->viewer)->get(route('profile.show', $this->owner))->assertNotFound();
    actingAs($this->owner)->get(route('profile.show', $this->owner))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Profile/Show')
            ->where('profile.hidden', true)
            ->where('profile.mine', true));

    actingAs($this->owner)->patch(route('profile.visibility'), ['hidden' => false])->assertSessionHasNoErrors();
    expect($this->owner->fresh()->profile_hidden)->toBeFalse();
    actingAs($this->viewer)->get(route('profile.show', $this->owner))->assertOk();

    actingAs($this->owner)->patch(route('profile.visibility'), ['hidden' => 'quizá'])->assertSessionHasErrors('hidden');
    actingAs($this->owner)->patch(route('profile.visibility'), [])->assertSessionHasErrors('hidden');
    expect($this->owner->fresh()->profile_hidden)->toBeFalse();
});

test('la configuración trae el interruptor del perfil y enlaza al perfil propio', function () {
    actingAs($this->owner)->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Profile/Edit')
            ->where('profileHidden', false));
});

test('el coche del club, el foro y las rutas enlazan al perfil cuando hay sesión', function () {
    $vehicle = Vehicle::factory()->create([
        'garage_id' => Garage::factory()->create(['user_id' => $this->owner->id])->id,
        'brand' => 'Seat', 'model' => 'León', 'is_active' => true,
    ]);
    $car = ClubCar::create(['vehicle_id' => $vehicle->id, 'user_id' => $this->owner->id]);

    $topic = ForumTopic::create([
        'user_id' => $this->owner->id, 'category' => 'general', 'title' => 'Un tema del dueño',
        'body' => 'Contenido del tema.', 'last_activity_at' => now(),
    ]);
    $reply = $topic->replies()->create(['user_id' => $this->owner->id, 'body' => 'Una respuesta.']);

    $route = TripRoute::create([
        'user_id' => $this->owner->id, 'title' => 'Ruta enlazada', 'region' => 'Aracena',
        'points' => [[37.89, -6.56], [37.87, -6.66]],
    ]);

    $profileUrl = route('profile.show', $this->owner);

    actingAs($this->viewer)->get(route('club.show', $car))
        ->assertInertia(fn ($page) => $page->where('car.author_id', $this->owner->id));

    actingAs($this->viewer)->get(route('community.show', $topic))
        ->assertInertia(fn ($page) => $page
            ->where('topic.author_url', $profileUrl)
            ->where('replies.data.0.author_url', $profileUrl));

    actingAs($this->viewer)->get(route('trips.routes.show', $route))
        ->assertInertia(fn ($page) => $page->where('trip.author_id', $this->owner->id));

    auth()->logout();
    $this->get(route('trips.routes.show', $route))
        ->assertInertia(fn ($page) => $page
            ->where('trip.author', null)
            ->where('trip.author_id', null));

    $publicForum = $this->get(route('community.show', $topic))->assertOk();
    $publicForum->assertInertia(fn ($page) => $page
        ->where('topic.author_url', null)
        ->where('replies.data.0.author_url', null));
});
