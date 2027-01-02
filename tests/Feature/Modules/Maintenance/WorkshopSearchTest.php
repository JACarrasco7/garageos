<?php

use App\Models\User;
use App\Modules\Community\Models\ContentReport;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopReview;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

test('se filtran talleres por servicio, marca y nota mínima a la vez, sin distinguir mayúsculas', function () {
    $a = Workshop::factory()->create([
        'name' => 'Talleres A', 'is_verified' => true,
        'services' => ['Frenos', 'Aceite'], 'brands' => ['Seat', 'Ford'],
    ]);
    $b = Workshop::factory()->create([
        'name' => 'Talleres B', 'is_verified' => true,
        'services' => ['Frenos'], 'brands' => ['Seat'],
    ]);
    Workshop::factory()->create([
        'name' => 'Talleres C', 'is_verified' => true,
        'services' => ['Neumáticos'], 'brands' => ['Seat'],
    ]);
    Workshop::factory()->create([
        'name' => 'Sin publicar', 'is_verified' => false,
        'services' => ['Frenos'], 'brands' => ['Seat'],
    ]);

    WorkshopReview::create(['workshop_id' => $a->id, 'user_id' => User::factory()->create()->id, 'rating' => 5]);
    WorkshopReview::create(['workshop_id' => $b->id, 'user_id' => User::factory()->create()->id, 'rating' => 4]);

    $this->get(route('workshops.public', ['service' => 'frenos']))
        ->assertInertia(fn ($page) => $page
            ->has('workshops.data', 2)
            ->where('services', ['Aceite', 'Frenos', 'Neumáticos'])
            ->where('brands', ['Ford', 'Seat']));

    $this->get(route('workshops.public', ['service' => 'Frenos', 'brand' => 'seat', 'min_rating' => 4.5]))
        ->assertInertia(fn ($page) => $page
            ->has('workshops.data', 1)
            ->where('workshops.data.0.name', 'Talleres A')
            ->where('filters.service', 'Frenos')
            ->where('filters.brand', 'seat'));

    $this->get(route('workshops.public', ['service' => 'Aceite', 'brand' => 'Ford']))
        ->assertInertia(fn ($page) => $page
            ->has('workshops.data', 1)
            ->where('workshops.data.0.name', 'Talleres A'));
});

test('por defecto salen primero los mejor valorados y los filtros se validan', function () {
    $low = Workshop::factory()->create(['name' => 'Peor', 'is_verified' => true]);
    $high = Workshop::factory()->create(['name' => 'Mejor', 'is_verified' => true]);
    WorkshopReview::create(['workshop_id' => $low->id, 'user_id' => User::factory()->create()->id, 'rating' => 3]);
    WorkshopReview::create(['workshop_id' => $high->id, 'user_id' => User::factory()->create()->id, 'rating' => 5]);

    $this->get(route('workshops.public'))
        ->assertInertia(fn ($page) => $page
            ->where('workshops.data.0.name', 'Mejor')
            ->where('workshops.data.1.name', 'Peor'));

    // Sin ubicación no se puede ordenar por cercanía: se queda en nota.
    $this->get(route('workshops.public', ['sort' => 'distance']))
        ->assertInertia(fn ($page) => $page
            ->where('filters.sort', 'rating')
            ->where('workshops.data.0.name', 'Mejor'));

    $this->get(route('workshops.public', ['min_rating' => 6]))->assertSessionHasErrors('min_rating');
    $this->get(route('workshops.public', ['sort' => 'inventado']))->assertSessionHasErrors('sort');
    $this->get(route('workshops.public', ['service' => str_repeat('a', 51)]))->assertSessionHasErrors('service');
    $this->get(route('workshops.public', ['lat' => 200]))->assertSessionHasErrors(['lat', 'lng']);
    $this->get(route('workshops.public', ['distance' => 10]))->assertSessionHasErrors(['lat', 'lng']);
});

test('cerca de ti filtra por distancia, ordena por cercanía y el mapa enseña lo mismo', function () {
    Workshop::factory()->create(['name' => 'Cerca', 'is_verified' => true, 'lat' => 37.254, 'lng' => -7.204]);
    Workshop::factory()->create(['name' => 'Medio', 'is_verified' => true, 'lat' => 37.30, 'lng' => -7.20]);
    Workshop::factory()->create(['name' => 'Lejos', 'is_verified' => true, 'lat' => 40.4168, 'lng' => -3.7038]);
    Workshop::factory()->create(['name' => 'Sin punto', 'is_verified' => true, 'lat' => null, 'lng' => null]);

    $this->get(route('workshops.public', ['lat' => 37.254, 'lng' => -7.204, 'distance' => 10, 'sort' => 'distance']))
        ->assertInertia(fn ($page) => $page
            ->has('workshops.data', 2)
            ->where('workshops.data.0.name', 'Cerca')
            ->where('workshops.data.0.distance_km', 0)
            ->where('workshops.data.1.name', 'Medio')
            ->where('workshops.data.1.distance_km', 5.1)
            ->has('places', 2)
            ->where('places.0.name', 'Cerca'));

    // Con la misma ubicación pero ordenando por nota, los cercanos siguen filtrados.
    $this->get(route('workshops.public', ['lat' => 37.254, 'lng' => -7.204, 'distance' => 10]))
        ->assertInertia(fn ($page) => $page
            ->has('workshops.data', 2)
            ->where('workshops.data.0.distance_km', 0)
            ->where('workshops.data.1.distance_km', 5.1));

    expect(session()->has('lat'))->toBeFalse()
        ->and(session()->has('lng'))->toBeFalse();
});

test('el mapa ordena por cercanía aunque no se filtre por distancia', function () {
    Workshop::factory()->create(['name' => 'Lejos', 'is_verified' => true, 'lat' => 40.4168, 'lng' => -3.7038]);
    Workshop::factory()->create(['name' => 'Medio', 'is_verified' => true, 'lat' => 37.30, 'lng' => -7.20]);
    Workshop::factory()->create(['name' => 'Cerca', 'is_verified' => true, 'lat' => 37.254, 'lng' => -7.204]);

    $this->get(route('workshops.public', ['lat' => 37.254, 'lng' => -7.204]))
        ->assertInertia(fn ($page) => $page
            ->has('places', 3)
            ->where('places.0.name', 'Cerca')
            ->where('places.1.name', 'Medio')
            ->where('places.2.name', 'Lejos'));
});

test('el mapa sin ubicación ordena por nombre y después por id', function () {
    Workshop::factory()->create(['name' => 'Zeta', 'is_verified' => true, 'lat' => 37.25, 'lng' => -7.20]);
    $first = Workshop::factory()->create(['name' => 'Alfa', 'is_verified' => true, 'lat' => 37.25, 'lng' => -7.20]);
    $second = Workshop::factory()->create(['name' => 'Alfa', 'is_verified' => true, 'lat' => 37.25, 'lng' => -7.20]);

    $this->get(route('workshops.public'))
        ->assertInertia(fn ($page) => $page
            ->has('places', 3)
            ->where('places.0.name', 'Alfa')
            ->where('places.0.id', $first->id)
            ->where('places.1.name', 'Alfa')
            ->where('places.1.id', $second->id)
            ->where('places.2.name', 'Zeta'));
});

test('el directorio pagina los talleres de 20 en 20', function () {
    Workshop::factory()->count(21)->create(['is_verified' => true]);

    $this->get(route('workshops.public'))
        ->assertInertia(fn ($page) => $page
            ->has('workshops.data', 20)
            ->where('workshops.total', 21)
            ->where('workshops.current_page', 1));

    $this->get(route('workshops.public', ['page' => 2]))
        ->assertInertia(fn ($page) => $page
            ->has('workshops.data', 1)
            ->where('workshops.current_page', 2));
});

test('el mapa carga como mucho 500 puntos y avisa cuando hay más', function () {
    $rows = [];
    for ($i = 1; $i <= 501; $i++) {
        $rows[] = [
            'user_id' => null,
            'name' => sprintf('Taller mapa %03d', $i),
            'city' => 'Huelva',
            'lat' => 37.25,
            'lng' => -7.20,
            'is_verified' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
    foreach (array_chunk($rows, 200) as $chunk) {
        DB::table('workshops')->insert($chunk);
    }

    $this->get(route('workshops.public'))
        ->assertInertia(fn ($page) => $page
            ->has('places', 500)
            ->where('placesTruncated', true)
            ->has('workshops.data', 20));

    $this->get(route('workshops.public', ['search' => 'Taller mapa 001']))
        ->assertInertia(fn ($page) => $page
            ->has('places', 1)
            ->where('placesTruncated', false));
});

test('las opciones de filtro se guardan en caché y se refrescan al cambiar un taller', function () {
    $workshop = Workshop::factory()->create(['is_verified' => true, 'services' => ['Frenos'], 'brands' => ['Seat']]);

    $this->get(route('workshops.public'))
        ->assertInertia(fn ($page) => $page->where('services', ['Frenos'])->where('brands', ['Seat']));

    // Insertado a pelo no dispara eventos del modelo: la siguiente visita sigue leyendo la caché.
    DB::table('workshops')->insert([
        'user_id' => null, 'name' => 'Taller directo', 'city' => 'Huelva', 'is_verified' => true,
        'services' => json_encode(['Nuevo servicio']), 'brands' => json_encode(['Nueva marca']),
        'created_at' => now(), 'updated_at' => now(),
    ]);

    $this->get(route('workshops.public'))
        ->assertInertia(fn ($page) => $page->where('services', ['Frenos'])->where('brands', ['Seat']));

    $workshop->update(['services' => ['Frenos', 'Nuevo servicio'], 'brands' => ['Seat', 'Nueva marca']]);

    $this->get(route('workshops.public'))
        ->assertInertia(fn ($page) => $page
            ->where('services', ['Frenos', 'Nuevo servicio'])
            ->where('brands', ['Nueva marca', 'Seat']));
});

test('el dueño edita web, horario, marcas y servicios en la ficha sin que la revisen otra vez', function () {
    $owner = User::factory()->create();
    $workshop = Workshop::factory()->create([
        'user_id' => $owner->id, 'is_verified' => true,
        'services' => ['Frenos'], 'brands' => null,
    ]);

    actingAs($owner)->put(route('workshops.profile', $workshop), [
        'website' => 'https://talleres.example.com',
        'opening_hours' => 'Lunes a viernes de 9:00 a 18:00',
        'brands' => 'Seat, seat, Ford, ',
        'services' => 'Frenos, Aceite',
    ])->assertSessionHasNoErrors();

    $workshop->refresh();
    expect($workshop->website)->toBe('https://talleres.example.com')
        ->and($workshop->opening_hours)->toBe('Lunes a viernes de 9:00 a 18:00')
        ->and($workshop->brands)->toBe(['Seat', 'Ford'])
        ->and($workshop->services)->toBe(['Frenos', 'Aceite'])
        ->and($workshop->is_verified)->toBeTrue();

    $this->get(route('workshops.public.show', $workshop))->assertInertia(fn ($page) => $page
        ->where('workshop.website', 'https://talleres.example.com')
        ->where('workshop.opening_hours', 'Lunes a viernes de 9:00 a 18:00')
        ->where('workshop.brands', ['Seat', 'Ford'])
        ->where('isOwner', true));

    // Se puede vaciar el horario y la web.
    $this->put(route('workshops.profile', $workshop), [
        'website' => null, 'opening_hours' => null, 'brands' => '', 'services' => '',
    ])->assertSessionHasNoErrors();
    expect($workshop->fresh()->website)->toBeNull()
        ->and($workshop->fresh()->opening_hours)->toBeNull()
        ->and($workshop->fresh()->brands)->toBe([])
        ->and($workshop->fresh()->services)->toBe([]);
});

test('solo el dueño cambia la ficha y la web debe ser http o https', function () {
    $owner = User::factory()->create();
    $workshop = Workshop::factory()->create(['user_id' => $owner->id, 'is_verified' => true]);

    auth()->logout();
    $this->put(route('workshops.profile', $workshop), ['website' => 'https://otro.example.com'])
        ->assertRedirect(route('login'));

    actingAs(User::factory()->create())->put(route('workshops.profile', $workshop), [
        'website' => 'https://intruso.example.com',
    ])->assertForbidden();
    expect($workshop->fresh()->website)->toBeNull();

    actingAs($owner)->put(route('workshops.profile', $workshop), [
        'website' => 'javascript:alert(1)',
        'brands' => str_repeat('a', 501),
    ])->assertSessionHasErrors(['website', 'brands']);
    expect($workshop->fresh()->website)->toBeNull();
});

test('el taller guarda web, horario y marcas al darse de alta', function () {
    $owner = User::factory()->create();

    actingAs($owner)->post(route('workshops.save'), [
        'name' => 'Talleres Sur', 'address' => 'Calle 1', 'city' => 'Huelva', 'phone' => '600000000',
        'website' => 'https://sur.example.com',
        'opening_hours' => 'L-S 8:00-20:00',
        'services' => 'Frenos, Aceite',
        'brands' => 'Seat, Ford',
    ])->assertSessionHasNoErrors();

    $workshop = Workshop::firstWhere('user_id', $owner->id);
    expect($workshop->website)->toBe('https://sur.example.com')
        ->and($workshop->opening_hours)->toBe('L-S 8:00-20:00')
        ->and($workshop->services)->toBe(['Frenos', 'Aceite'])
        ->and($workshop->brands)->toBe(['Seat', 'Ford']);

    actingAs($owner)->get(route('workshops.mine'))->assertInertia(fn ($page) => $page
        ->where('workshop.website', 'https://sur.example.com')
        ->where('workshop.opening_hours', 'L-S 8:00-20:00')
        ->where('workshop.brands', 'Seat, Ford'));
});

test('las opiniones de clientes con trabajo confirmado salen primero', function () {
    $owner = User::factory()->create();
    $workshop = Workshop::factory()->create(['user_id' => $owner->id, 'is_verified' => true]);
    $confirmed = User::factory()->create(['name' => 'Cliente Fiel']);
    $other = User::factory()->create(['name' => 'Visitante']);

    $vehicle = Vehicle::factory()->for(Garage::factory()->for($confirmed))->create();
    MaintenanceEntry::create([
        'vehicle_id' => $vehicle->id, 'workshop_id' => $workshop->id, 'type' => 'frenos',
        'title' => 'Discos', 'km_at_service' => 1000, 'service_date' => '2026-01-01', 'is_verified' => true,
    ]);

    actingAs($confirmed)->post(route('workshops.review', $workshop), ['rating' => 5, 'comment' => 'Cliente'])->assertSessionHasNoErrors();
    WorkshopReview::where('user_id', $confirmed->id)->sole()
        ->forceFill(['created_at' => now()->subDays(5), 'updated_at' => now()->subDays(5)])->save();

    actingAs($other)->post(route('workshops.review', $workshop), ['rating' => 3, 'comment' => 'Reciente'])->assertSessionHasNoErrors();

    $this->get(route('workshops.public.show', $workshop))->assertInertia(fn ($page) => $page
        ->has('reviews', 2)
        ->where('reviews.0.author', 'Cliente')
        ->where('reviews.0.is_client', true)
        ->where('reviews.1.author', 'Visitante')
        ->where('reviews.1.is_client', false));
});

test('una opinión se denuncia, moderación la oculta y deja de contar en la nota', function () {
    $owner = User::factory()->create();
    $workshop = Workshop::factory()->create(['user_id' => $owner->id, 'is_verified' => true, 'name' => 'Talleres Pepe']);
    $reviewer = User::factory()->create();
    $reporter = User::factory()->create();

    actingAs($reviewer)->post(route('workshops.review', $workshop), [
        'rating' => 1, 'comment' => 'Insultos', 'work_type' => 'frenos',
    ])->assertSessionHasNoErrors();
    actingAs(User::factory()->create())->post(route('workshops.review', $workshop), [
        'rating' => 5, 'comment' => 'Muy bien', 'work_type' => 'aceite',
    ])->assertSessionHasNoErrors();
    $review = WorkshopReview::where('user_id', $reviewer->id)->sole();

    auth()->logout();
    $this->post(route('community.reports.store'), ['type' => 'review', 'id' => $review->id, 'reason' => 'Ofensivo'])
        ->assertRedirect(route('login'));

    actingAs($reporter)->post(route('community.reports.store'), ['type' => 'review', 'id' => $review->id, 'reason' => 'Ofensivo'])
        ->assertSessionHasNoErrors();
    $this->post(route('community.reports.store'), ['type' => 'review', 'id' => $review->id, 'reason' => 'Otra vez'])
        ->assertSessionHasNoErrors();
    expect(ContentReport::count())->toBe(1);

    $this->get(route('community.reports.index'))->assertForbidden();
    $this->put(route('community.visibility', ['type' => 'review', 'id' => $review->id]), ['hidden' => true])->assertForbidden();

    $moderator = User::factory()->create()->assignRole(Role::findOrCreate('admin'));
    actingAs($moderator)->get(route('community.reports.index'))->assertInertia(fn ($page) => $page
        ->has('reports', 1)
        ->where('reports.0.type', 'review')
        ->where('reports.0.title', 'Opinión en Talleres Pepe')
        ->where('reports.0.body', 'Insultos'));

    $this->put(route('community.visibility', ['type' => 'review', 'id' => $review->id]), ['hidden' => true])
        ->assertSessionHasNoErrors();
    expect($review->fresh()->hidden_at)->not->toBeNull();

    auth()->logout();
    $this->get(route('workshops.public.show', $workshop))->assertInertia(fn ($page) => $page
        ->has('reviews', 1)
        ->where('reviews.0.comment', 'Muy bien')
        ->where('workshop.rating', 5)
        ->where('workshop.reviews_count', 1)
        ->where('typeCounts', [['work_type' => 'aceite', 'count' => 1]]));
});

test('busca talleres por texto y listas sin tildes ni mayúsculas y escapa comodines', function () {
    $workshop = Workshop::factory()->create([
        'name' => 'Mecánica del Sur', 'city' => 'Alcalá de Guadaíra', 'province' => 'Sevilla',
        'is_verified' => true, 'services' => ['Neumáticos'], 'brands' => ['Citroën'],
    ]);
    Workshop::factory()->create(['name' => 'Taller 100% aceite', 'is_verified' => true]);
    Workshop::factory()->create(['name' => 'Taller 100 grados', 'is_verified' => true]);

    $this->get(route('workshops.public', ['search' => 'mecanica']))
        ->assertInertia(fn ($page) => $page->has('workshops.data', 1)->where('workshops.data.0.id', $workshop->id));
    $this->get(route('workshops.public', ['search' => 'MECÁNICA']))
        ->assertInertia(fn ($page) => $page->has('workshops.data', 1)->where('workshops.data.0.id', $workshop->id));
    $this->get(route('workshops.public', ['search' => 'alcala']))
        ->assertInertia(fn ($page) => $page->has('workshops.data', 1)->where('workshops.data.0.id', $workshop->id));
    $this->get(route('workshops.public', ['service' => 'neumaticos']))
        ->assertInertia(fn ($page) => $page->has('workshops.data', 1)->where('workshops.data.0.id', $workshop->id));
    $this->get(route('workshops.public', ['brand' => 'citroen']))
        ->assertInertia(fn ($page) => $page->has('workshops.data', 1)->where('workshops.data.0.id', $workshop->id));
    $this->get(route('workshops.public', ['search' => '100%']))
        ->assertInertia(fn ($page) => $page->has('workshops.data', 1)->where('workshops.data.0.name', 'Taller 100% aceite'));
});
