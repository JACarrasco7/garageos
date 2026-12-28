<?php

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopReview;
use App\Modules\Vehicle\Models\Vehicle;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->mechanic = User::factory()->create();
    $this->client = User::factory()->create();
    $this->workshop = Workshop::create(['user_id' => $this->mechanic->id, 'name' => 'Talleres Pepe', 'address' => 'Calle 1', 'city' => 'Huelva', 'is_verified' => true]);
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->client))->create(['share_history' => true, 'current_km' => 50000]);
    $this->data = [
        'type' => 'frenos', 'title' => 'Discos', 'km_at_service' => 60000, 'service_date' => '2026-01-10',
        'cost' => 345.67, 'notes' => 'secreto', 'workshop_id' => $this->workshop->id,
    ];
    $this->addEntry = function (): MaintenanceEntry {
        actingAs($this->client)->post(route('maintenance.store', $this->vehicle), $this->data)->assertSessionHasNoErrors();

        return MaintenanceEntry::sole();
    };
});

test('el taller confirma un trabajo sin ver el coste ni las notas, y el comprador lo ve', function () {
    $entry = ($this->addEntry)();
    expect($entry->is_verified)->toBeFalse()
        ->and(Notification::where('user_id', $this->mechanic->id)->where('type', 'taller')->count())->toBe(1);

    actingAs($this->mechanic)->get(route('workshops.mine'))
        ->assertInertia(fn ($page) => $page->has('jobs', 1)->where('jobs.0.title', 'Discos'))
        ->assertDontSee('345.67')->assertDontSee('secreto')->assertDontSee($this->client->email);

    $this->put(route('workshops.confirm', $entry), ['done' => true])->assertSessionHasNoErrors();

    $this->get(route('public.vehicles.show', $this->vehicle->qr_token))
        ->assertInertia(fn ($page) => $page->where('entries.0.confirmed_by', 'Talleres Pepe')->where('summary.confirmed', 1));
});

test('cambiar un trabajo confirmado le quita la confirmación, y el dueño no se la puede dar', function () {
    $entry = ($this->addEntry)();
    actingAs($this->client)->put(route('workshops.confirm', $entry), ['done' => true])->assertForbidden();

    actingAs($this->mechanic)->put(route('workshops.confirm', $entry), ['done' => true]);
    actingAs($this->client)->put(route('maintenance.update', $entry), [...$this->data, 'notes' => 'otra']);
    expect($entry->fresh()->is_verified)->toBeTrue();

    $this->put(route('maintenance.update', $entry), [...$this->data, 'km_at_service' => 40000, 'is_verified' => true]);
    expect($entry->fresh()->is_verified)->toBeFalse();
});

test('un taller no confirma trabajos de otros ni los de su propio coche', function () {
    $entry = ($this->addEntry)();
    $rival = User::factory()->create();
    Workshop::create(['user_id' => $rival->id, 'name' => 'Otro', 'is_verified' => true]);
    actingAs($rival)->put(route('workshops.confirm', $entry), ['done' => true])->assertForbidden();

    $this->vehicle->garage->update(['user_id' => $this->mechanic->id]);
    actingAs($this->mechanic)->put(route('workshops.confirm', $entry), ['done' => true])->assertForbidden();
});

test('si no es suyo, el trabajo se queda sin taller', function () {
    $entry = ($this->addEntry)();
    actingAs($this->mechanic)->put(route('workshops.confirm', $entry), ['done' => false]);

    expect($entry->fresh()->workshop_id)->toBeNull();
});

test('un taller nuevo no sale en el directorio hasta que lo publica administración', function () {
    $owner = User::factory()->create();
    actingAs($owner)->post(route('workshops.save'), [
        'name' => 'Nuevo', 'address' => 'Calle 2', 'city' => 'Sevilla', 'phone' => '600000000', 'services' => 'Frenos, , Aceite', 'is_verified' => true,
    ])->assertSessionHasNoErrors();
    $new = Workshop::where('name', 'Nuevo')->sole();

    expect($new->is_verified)->toBeFalse()->and($new->services)->toBe(['Frenos', 'Aceite']);
    $this->put(route('workshops.verify', $new), ['verified' => true])->assertForbidden();

    auth()->logout();
    $this->get(route('workshops.public'))->assertInertia(fn ($page) => $page->has('workshops.data', 1));
    $this->get(route('workshops.public.show', $new))->assertNotFound();

    actingAs(User::factory()->create()->assignRole(Role::findOrCreate('superadmin')))->put(route('workshops.verify', $new), ['verified' => true]);
    $this->get(route('workshops.public', ['search' => 'sevilla']))->assertInertia(fn ($page) => $page->has('workshops.data', 1));
});

test('la reseña pública enseña solo el nombre corto de quien opina, no el apellido', function () {
    $reviewer = User::factory()->create(['name' => 'Cliente Apellido']);
    actingAs($reviewer)->post(route('workshops.review', $this->workshop), ['rating' => 5, 'comment' => 'Muy bien']);

    auth()->logout();
    $this->get(route('workshops.public.show', $this->workshop))
        ->assertInertia(fn ($page) => $page->where('reviews.0.author', 'Cliente'))
        ->assertDontSee('Cliente Apellido');
});

test('cada persona opina una vez, y el dueño no se puntúa', function () {
    actingAs($this->client)->post(route('workshops.review', $this->workshop), ['rating' => 5, 'comment' => 'Bien']);
    $this->post(route('workshops.review', $this->workshop), ['rating' => 4]);
    actingAs($this->mechanic)->post(route('workshops.review', $this->workshop), ['rating' => 5])->assertForbidden();

    $this->get(route('workshops.public.show', $this->workshop))->assertInertia(fn ($page) => $page
        ->has('reviews', 1)->where('workshop.rating', 4)->where('reviews.0.is_client', false));
});

test('la reseña guarda trabajo, coche y coste, y la ficha solo enseña marca y modelo', function () {
    actingAs($this->client)->post(route('workshops.review', $this->workshop), [
        'rating' => 5,
        'comment' => 'Bien',
        'work_type' => 'frenos',
        'vehicle_id' => $this->vehicle->id,
        'cost' => 120.5,
    ])->assertSessionHasNoErrors();

    $review = WorkshopReview::sole();
    expect($review->work_type)->toBe('frenos')
        ->and($review->vehicle_id)->toBe($this->vehicle->id)
        ->and((float) $review->cost)->toBe(120.5);

    $this->get(route('workshops.public.show', $this->workshop))
        ->assertInertia(fn ($page) => $page
            ->where('reviews.0.work_type', 'frenos')
            ->where('reviews.0.vehicle', ['brand' => $this->vehicle->brand, 'model' => $this->vehicle->model])
            ->where('reviews.0.cost', 120.5)
            ->where('myReview.work_type', 'frenos'));

    auth()->logout();
    $this->get(route('workshops.public.show', $this->workshop))
        ->assertDontSee($this->vehicle->plate)
        ->assertDontSee($this->vehicle->vin)
        ->assertDontSee($this->client->email);
});

test('la reseña rechaza tipo inventado, coche ajeno y coste no positivo', function () {
    $other = User::factory()->create();
    $otherVehicle = Vehicle::factory()->for(Garage::factory()->for($other))->create();

    actingAs($this->client)->post(route('workshops.review', $this->workshop), [
        'rating' => 4,
        'work_type' => 'inventado',
        'vehicle_id' => $otherVehicle->id,
        'cost' => 0,
    ])->assertSessionHasErrors(['work_type', 'vehicle_id', 'cost']);

    $this->post(route('workshops.review', $this->workshop), ['rating' => 4, 'cost' => -10])
        ->assertSessionHasErrors('cost');

    expect(WorkshopReview::count())->toBe(0);
});

test('la ficha cuenta las reseñas por trabajo y deja filtrar por tipo', function () {
    actingAs($this->client)->post(route('workshops.review', $this->workshop), ['rating' => 5, 'work_type' => 'frenos']);
    actingAs(User::factory()->create())->post(route('workshops.review', $this->workshop), ['rating' => 4, 'work_type' => 'aceite']);
    actingAs(User::factory()->create())->post(route('workshops.review', $this->workshop), ['rating' => 3, 'work_type' => 'frenos']);

    $this->get(route('workshops.public.show', $this->workshop))->assertInertia(fn ($page) => $page
        ->has('reviews', 3)
        ->where('typeCounts', [
            ['work_type' => 'aceite', 'count' => 1],
            ['work_type' => 'frenos', 'count' => 2],
        ]));

    $this->get(route('workshops.public.show', ['workshop' => $this->workshop, 'type' => 'frenos']))
        ->assertInertia(fn ($page) => $page
            ->where('filter', 'frenos')->has('reviews', 2)
            ->where('reviews.0.work_type', 'frenos')->where('reviews.1.work_type', 'frenos'));

    $this->get(route('workshops.public.show', ['workshop' => $this->workshop, 'type' => 'inventado']))
        ->assertSessionHasErrors('type');
});

test('el taller responde, edita y borra su respuesta sin tocar la reseña', function () {
    actingAs($this->client)->post(route('workshops.review', $this->workshop), [
        'rating' => 2, 'comment' => 'Tardaron', 'work_type' => 'frenos',
    ]);
    $review = WorkshopReview::sole();

    actingAs($this->mechanic)->put(route('workshops.reviews.reply', [$this->workshop, $review]), [
        'reply' => 'Lo sentimos, gracias por venir',
    ])->assertSessionHasNoErrors();
    expect($review->fresh()->reply)->toBe('Lo sentimos, gracias por venir');

    $this->get(route('workshops.public.show', $this->workshop))
        ->assertInertia(fn ($page) => $page->where('reviews.0.reply', 'Lo sentimos, gracias por venir'));

    $this->put(route('workshops.reviews.reply', [$this->workshop, $review]), ['reply' => 'Respuesta nueva'])
        ->assertSessionHasNoErrors();
    expect($review->fresh()->rating)->toBe(2)
        ->and($review->fresh()->comment)->toBe('Tardaron')
        ->and($review->fresh()->reply)->toBe('Respuesta nueva');

    $this->delete(route('workshops.reviews.reply.destroy', [$this->workshop, $review]))->assertSessionHasNoErrors();
    expect($review->fresh()->reply)->toBeNull()
        ->and($review->fresh()->comment)->toBe('Tardaron');
});

test('solo el dueño del taller responde, y no en reseñas de otro taller ni con más de 500 letras', function () {
    actingAs($this->client)->post(route('workshops.review', $this->workshop), ['rating' => 2]);
    $review = WorkshopReview::sole();
    $rival = User::factory()->create();
    $rivalWorkshop = Workshop::create(['user_id' => $rival->id, 'name' => 'Otro', 'is_verified' => true]);

    actingAs($this->client)->put(route('workshops.reviews.reply', [$this->workshop, $review]), ['reply' => 'Mía'])->assertForbidden();
    $this->delete(route('workshops.reviews.reply.destroy', [$this->workshop, $review]))->assertForbidden();

    actingAs($rival)->put(route('workshops.reviews.reply', [$this->workshop, $review]), ['reply' => 'Intruso'])->assertForbidden();
    actingAs($this->mechanic)->put(route('workshops.reviews.reply', [$rivalWorkshop, $review]), ['reply' => 'Cruzado'])->assertNotFound();

    actingAs($this->mechanic)->put(route('workshops.reviews.reply', [$this->workshop, $review]), ['reply' => str_repeat('a', 501)])
        ->assertSessionHasErrors('reply');
    $this->put(route('workshops.reviews.reply', [$this->workshop, $review]), ['reply' => '   '])
        ->assertSessionHasErrors('reply');

    $this->put(route('workshops.review', $this->workshop), ['rating' => 1])->assertStatus(405);
    $this->delete(route('workshops.review', $this->workshop))->assertStatus(405);

    expect($review->fresh()->reply)->toBeNull();
});
