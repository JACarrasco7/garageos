<?php

use App\Models\User;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\ForumPhoto;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Identity\Actions\DeleteAccountAction;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehiclePhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
    $this->owner = User::factory()->create(['name' => 'Ana']);
    $this->other = User::factory()->create();
    $this->vehicle = Vehicle::factory()->create([
        'garage_id' => Garage::factory()->create(['user_id' => $this->owner->id])->id,
        'brand' => 'Alfa Romeo', 'model' => 'Brera', 'plate' => '4321XYZ', 'current_km' => 187654, 'is_active' => true,
    ]);
    $this->photo = VehiclePhoto::factory()->create(['vehicle_id' => $this->vehicle->id, 'category' => 'lateral']);
    VehiclePhoto::factory()->create(['vehicle_id' => $this->vehicle->id, 'category' => 'averia']);
});

function publicarEnClub(): ClubCar
{
    actingAs(test()->owner)->put(route('club.save', test()->vehicle), ['body' => 'Lo busqué dos años.'])->assertSessionHasNoErrors();

    return ClubCar::sole();
}

test('enseña fotos, historia y modificaciones, y nada que identifique o cueste', function () {
    $this->vehicle->maintenanceEntries()->create(['type' => 'modificacion', 'title' => 'Escape Ragazzon', 'service_date' => '2024-05-01', 'km_at_service' => 150123, 'cost' => 987.65, 'notes' => 'regateado']);
    $this->vehicle->maintenanceEntries()->create(['type' => 'aceite', 'title' => 'Aceite Selenia', 'service_date' => '2024-05-01', 'km_at_service' => 150123]);
    $car = publicarEnClub();

    actingAs($this->other)->get(route('club.show', $car))
        ->assertInertia(fn ($page) => $page
            ->has('car.photos', 1)
            ->has('car.mods', 1)
            ->where('car.mods.0.title', 'Escape Ragazzon')
            ->where('car.vehicle_id', null))
        ->assertDontSee(['4321XYZ', '187654', '150123', '987.65', 'regateado', 'Aceite Selenia', $this->owner->email]);

    $this->get(route('club.index', ['search' => 'romeo bre']))->assertInertia(fn ($page) => $page->has('cars.data', 1));
    $this->get(route('club.index', ['search' => 'golf']))->assertInertia(fn ($page) => $page->has('cars.data', 0));
});

test('el club enseña solo el nombre corto del dueño del coche', function () {
    $this->owner->forceFill(['name' => 'Ana Ruiz'])->save();
    $car = publicarEnClub();

    actingAs($this->other)->get(route('club.index'))
        ->assertInertia(fn ($page) => $page->where('cars.data.0.author', 'Ana'))
        ->assertDontSee('Ana Ruiz');

    actingAs($this->other)->get(route('club.show', $car))
        ->assertInertia(fn ($page) => $page->where('car.author', 'Ana'))
        ->assertDontSee('Ana Ruiz');
});

test('sin foto no se publica, y nadie publica el coche de otro', function () {
    actingAs($this->other)->put(route('club.save', $this->vehicle), ['body' => 'Mío'])->assertForbidden();

    $this->photo->delete();
    actingAs($this->owner)->put(route('club.save', $this->vehicle), ['body' => 'x'])->assertSessionHasErrors('photos');

    expect(ClubCar::count())->toBe(0);
});

test('el me gusta se pone y se quita, pero no al coche propio', function () {
    $car = publicarEnClub();
    $this->post(route('club.like', $car))->assertForbidden();

    actingAs($this->other)->post(route('club.like', $car));
    expect($car->likes()->count())->toBe(1);
    $this->post(route('club.like', $car));
    expect($car->likes()->count())->toBe(0);
});

test('lo que oculta un moderador no se ve ni se puede volver a publicar', function () {
    $car = publicarEnClub();
    actingAs($this->other)->post(route('community.reports.store'), ['type' => 'car', 'id' => $car->id, 'reason' => 'Se ve a gente'])->assertSessionHasNoErrors();

    actingAs(User::factory()->create()->assignRole(Role::findOrCreate('admin')))
        ->get(route('community.reports.index'))->assertInertia(fn ($page) => $page->where('reports.0.title', 'Alfa Romeo Brera'));
    $this->put(route('community.visibility', ['type' => 'car', 'id' => $car->id]), ['hidden' => true]);

    actingAs($this->other)->get(route('club.show', $car))->assertNotFound();
    actingAs($this->owner)->put(route('club.save', $this->vehicle), ['body' => 'Otra vez'])->assertForbidden();
    $this->delete(route('club.destroy', $this->vehicle));
    expect(ClubCar::count())->toBe(1);
});

test('en el foro se suben fotos, el autor enlaza su coche y solo él las borra', function () {
    $car = publicarEnClub();
    $this->post(route('community.store'), [
        'category' => 'averias', 'title' => 'Pierde aceite', 'body' => 'Mirad la foto, por favor.',
        'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
    ])->assertSessionHasNoErrors();
    $topic = ForumTopic::sole();
    $photo = $topic->photos()->first();
    Storage::disk('local')->assertExists($photo->file_path);

    actingAs($this->other)->get(route('community.show', $topic))
        ->assertInertia(fn ($page) => $page->has('topic.photos', 2)->where('topic.car.id', $car->id));
    $this->delete(route('community.photos.destroy', $photo))->assertForbidden();
    $this->post(route('community.replies.store', $topic), [
        'body' => 'Es el retén.', 'photos' => array_fill(0, 5, UploadedFile::fake()->image('x.jpg')),
    ])->assertSessionHasErrors('photos');

    actingAs($this->owner)->delete(route('community.photos.destroy', $photo))->assertSessionHasNoErrors();
    Storage::disk('local')->assertMissing($photo->file_path);
});

test('una cuenta recién creada publica su coche en el club y lo quita', function () {
    $this->post('/register', [
        'name' => 'Nueva Persona',
        'email' => 'nueva@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'gdpr_consent' => '1',
    ])->assertRedirect(route('vehicles.create', absolute: false));
    $user = User::where('email', 'nueva@example.com')->sole();
    $user->markEmailAsVerified();

    actingAs($user)->get(route('club.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Club/Index')->has('mine', 0)->has('cars.data', 0));

    actingAs($user)->post(route('vehicles.store'), [
        'plate' => '7777KKK',
        'brand' => 'Seat',
        'model' => 'León',
        'year' => 2020,
        'fuel_type' => 'gasolina',
        'current_km' => 40000,
    ])->assertSessionHasNoErrors();
    $vehicle = Vehicle::where('plate', '7777KKK')->sole();

    actingAs($user)->get(route('club.index'))
        ->assertInertia(fn ($page) => $page->has('mine', 1)->where('mine.0.id', $vehicle->id));
    actingAs($user)->get(route('club.edit', $vehicle))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Club/Form')->has('photos', 0));

    actingAs($user)->put(route('club.save', $vehicle), ['body' => 'Mi primer coche'])
        ->assertSessionHasErrors(['photos' => 'Sube antes una foto del coche.']);
    expect(ClubCar::count())->toBe(0);

    actingAs($user)->post(route('vehicles.photos.store', $vehicle), [
        'files' => [UploadedFile::fake()->image('coche.jpg')],
        'category' => 'principal',
    ])->assertSessionHasNoErrors();

    actingAs($user)->put(route('club.save', $vehicle), ['body' => 'Mi primer coche'])
        ->assertRedirect();
    $car = ClubCar::sole();

    actingAs($user)->get(route('club.show', $car))
        ->assertInertia(fn ($page) => $page->component('Club/Show')
            ->where('car.mine', true)
            ->where('car.vehicle_id', $vehicle->id)
            ->where('car.author', 'Nueva'));
    actingAs($this->other)->get(route('club.show', $car))
        ->assertInertia(fn ($page) => $page->where('car.mine', false)->where('car.vehicle_id', null));
    actingAs($this->other)->get(route('club.index'))
        ->assertInertia(fn ($page) => $page->has('cars.data', 1));

    actingAs($this->other)->delete(route('club.destroy', $vehicle))->assertForbidden();
    actingAs($user)->delete(route('club.destroy', $vehicle))
        ->assertRedirect(route('vehicles.show', $vehicle));

    expect(ClubCar::count())->toBe(0);
    actingAs($this->other)->get(route('club.index'))
        ->assertInertia(fn ($page) => $page->has('cars.data', 0));
    actingAs($user)->get(route('club.index'))
        ->assertInertia(fn ($page) => $page->has('mine', 1)->where('mine.0.id', $vehicle->id));
});

test('al borrar la cuenta se van su coche del club y sus fotos del foro', function () {
    publicarEnClub();
    $topic = ForumTopic::create(['user_id' => $this->owner->id, 'category' => 'general', 'title' => 'Hola', 'body' => 'Hola a todos', 'last_activity_at' => now()]);
    $topic->addPhotos([UploadedFile::fake()->image('yo.jpg')]);
    $path = ForumPhoto::sole()->file_path;

    app(DeleteAccountAction::class)->execute($this->owner);

    expect(ClubCar::count())->toBe(0)->and(ForumPhoto::count())->toBe(0)->and(ForumTopic::count())->toBe(1);
    Storage::disk('local')->assertMissing($path);
});

test('el club busca sin tildes ni mayúsculas y escapa los comodines', function () {
    ClubCar::create(['vehicle_id' => $this->vehicle->id, 'user_id' => $this->owner->id]);
    $otherOwner = User::factory()->create();
    $accented = Vehicle::factory()->for(Garage::factory()->for($otherOwner))->create(['brand' => 'Citroën', 'model' => 'C4']);
    ClubCar::create(['vehicle_id' => $accented->id, 'user_id' => $otherOwner->id]);
    $percent = Vehicle::factory()->for(Garage::factory()->for($otherOwner))->create(['brand' => 'Seat', 'model' => '100%']);
    ClubCar::create(['vehicle_id' => $percent->id, 'user_id' => $otherOwner->id]);
    $plain = Vehicle::factory()->for(Garage::factory()->for($otherOwner))->create(['brand' => 'Seat', 'model' => '100 grados']);
    ClubCar::create(['vehicle_id' => $plain->id, 'user_id' => $otherOwner->id]);

    actingAs($this->other);

    $this->get(route('club.index', ['search' => 'citroen']))
        ->assertInertia(fn ($page) => $page->has('cars.data', 1)->where('cars.data.0.name', 'Citroën C4'));
    $this->get(route('club.index', ['search' => 'CITROËN']))
        ->assertInertia(fn ($page) => $page->has('cars.data', 1)->where('cars.data.0.name', 'Citroën C4'));
    $this->get(route('club.index', ['search' => 'álfa']))
        ->assertInertia(fn ($page) => $page->has('cars.data', 1)->where('cars.data.0.name', 'Alfa Romeo Brera'));
    $this->get(route('club.index', ['search' => '100%']))
        ->assertInertia(fn ($page) => $page->has('cars.data', 1)->where('cars.data.0.name', 'Seat 100%'));
});
