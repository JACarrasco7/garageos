<?php

use App\Models\User;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Guides\Models\Guide;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopReview;
use App\Modules\Vehicle\Models\Vehicle;

test('la portada trae el contenido en el HTML inicial, canonical, imagen 1200x630 y preguntas frecuentes', function () {
    $response = $this->get('/')->assertOk();
    $html = $response->getContent();

    expect($html)
        ->toContain('<h1')
        ->toContain('El historial de tu coche, listo para enseñar.')
        ->toContain('Añadir mi coche')
        ->toContain('Preguntas frecuentes')
        ->toContain('<link rel="canonical" href="'.url('/').'">')
        ->toContain('<meta property="og:image" content="'.asset('images/og-default.png').'">')
        ->toContain('<meta property="og:image:width" content="1200">')
        ->toContain('<meta property="og:image:height" content="630">')
        ->toContain('"@type":"FAQPage"')
        ->toContain('"@type":"WebSite"');

    expect(substr_count($html, '<h1'))->toBe(1);

    $response->assertInertia(fn ($page) => $page->component('Welcome')->has('faqs', 6)->has('steps', 3));
});

test('el foro pinta la lista y el tema en el HTML inicial con datos estructurados reales', function () {
    $author = User::factory()->create(['name' => 'María García López']);
    $topic = ForumTopic::create([
        'user_id' => $author->id, 'category' => 'averias', 'brand' => 'Seat', 'model' => 'León',
        'title' => 'Tirones en frío al arrancar', 'body' => 'El coche tiembla a 2.000 vueltas y pierde aceite.',
        'last_activity_at' => now(),
    ]);
    $hidden = ForumTopic::create([
        'user_id' => $author->id, 'category' => 'general', 'title' => 'Tema oculto de moderación',
        'body' => 'No debe salir.', 'last_activity_at' => now(),
    ]);
    $hidden->forceFill(['hidden_at' => now()])->save();

    $index = $this->get(route('community.index'))->assertOk();
    expect($index->getContent())
        ->toContain('Tirones en frío al arrancar')
        ->toContain('"@type":"BreadcrumbList"')
        ->toContain('<link rel="canonical" href="'.route('community.index').'">')
        ->not->toContain('Tema oculto de moderación')
        ->not->toContain('noindex');

    $show = $this->get(route('community.show', $topic))->assertOk();
    $html = $show->getContent();
    expect($html)
        ->toContain('El coche tiembla a 2.000 vueltas y pierde aceite.')
        ->toContain('"@type":"DiscussionForumPosting"')
        ->toContain('"@type":"BreadcrumbList"')
        ->toContain('<link rel="canonical" href="'.route('community.show', $topic).'">')
        ->not->toContain('María García López')
        ->not->toContain('noindex');
    expect(substr_count($html, '<h1'))->toBe(1);
});

test('las búsquedas del foro y el buscador de la comunidad no se indexan', function () {
    $this->get(route('community.index', ['search' => 'bobina']))->assertOk()
        ->assertInertia(fn ($page) => $page->where('meta.private', true));

    $user = User::factory()->create();
    $this->actingAs($user)->get(route('community.search', ['q' => 'bobina']))->assertOk()
        ->assertInertia(fn ($page) => $page->where('meta.private', true));
});

test('las guías publicadas llevan Article y contenido inicial; sin guías no se indexa el listado', function () {
    $this->get(route('guides.index'))->assertOk()
        ->assertInertia(fn ($page) => $page->where('meta.private', true))
        ->assertSee('Ir al foro');

    $guide = Guide::create([
        'title' => 'Cambiar el aceite', 'slug' => 'cambiar-el-aceite', 'summary' => 'Paso a paso',
        'body' => "## Antes\nTexto de la guía.", 'published_at' => now()->subDay(),
    ]);

    $this->get(route('guides.index'))->assertOk()
        ->assertDontSee('noindex')
        ->assertSee('Cambiar el aceite');

    $show = $this->get(route('guides.show', $guide->slug))->assertOk();
    expect($show->getContent())
        ->toContain('<h1')
        ->toContain('Cambiar el aceite')
        ->toContain('<h2>Antes</h2>')
        ->toContain('"@type":"Article"')
        ->toContain('<link rel="canonical" href="'.route('guides.show', $guide->slug).'">')
        ->not->toContain('noindex');
});

test('la página de modelo se lee sin sesión, se indexa con contenido y no cuando está vacía', function () {
    $empty = $this->get(route('models.show', ['brand' => 'seat', 'model' => 'leon']))->assertOk();
    expect($empty->getContent())
        ->toContain('Seat Leon')
        ->toContain('noindex')
        ->toContain('Abrir un tema');

    $author = User::factory()->create();
    ForumTopic::create([
        'user_id' => $author->id, 'category' => 'averias', 'brand' => 'Seat', 'model' => 'León',
        'title' => 'Duda del aceite del León', 'body' => 'Qué aceite lleva este motor.', 'last_activity_at' => now(),
    ]);

    $withContent = $this->get(route('models.show', ['brand' => 'seat', 'model' => 'leon']))->assertOk();
    expect($withContent->getContent())
        ->toContain('Duda del aceite del León')
        ->toContain('"@type":"BreadcrumbList"')
        ->toContain('<link rel="canonical" href="'.route('models.show', ['brand' => 'seat', 'model' => 'leon']).'">')
        ->not->toContain('noindex');
});

test('el taller público pinta su ficha, solo enseña valoraciones reales y no indexa fichas vacías o sin comprobar', function () {
    $workshop = Workshop::factory()->create([
        'name' => 'Talleres Prueba', 'city' => 'Madrid', 'province' => 'Madrid',
        'address' => 'Calle Mayor 1', 'description' => 'Taller de barrio con casi 20 años.', 'is_verified' => true,
    ]);
    $client = User::factory()->create(['name' => 'Ana Ruiz']);
    WorkshopReview::create([
        'workshop_id' => $workshop->id, 'user_id' => $client->id, 'rating' => 5, 'comment' => 'Muy bien, rápido y claro.',
    ]);

    $show = $this->get(route('workshops.public.show', $workshop))->assertOk();
    $html = $show->getContent();
    expect($html)
        ->toContain('Talleres Prueba')
        ->toContain('Taller de barrio con casi 20 años.')
        ->toContain('Muy bien, rápido y claro.')
        ->toContain('"@type":"AutoRepair"')
        ->toContain('"@type":"AggregateRating"')
        ->toContain('"ratingValue":5')
        ->toContain('"reviewCount":1')
        ->toContain('<link rel="canonical" href="'.route('workshops.public.show', $workshop).'">')
        ->not->toContain('noindex');

    $index = $this->get(route('workshops.public'))->assertOk();
    expect($index->getContent())->toContain('Talleres Prueba')->toContain('"@type":"ItemList"')->not->toContain('noindex');

    $filtered = $this->get(route('workshops.public', ['search' => 'no-existe-zzz']))->assertOk();
    expect($filtered->getContent())->toContain('noindex')->toContain('Ver todos los talleres')->toContain('Preguntar en el foro');

    $unverified = Workshop::factory()->create(['name' => 'Taller Sin Comprobar', 'is_verified' => false]);
    $owner = User::factory()->create();
    $unverified->update(['user_id' => $owner->id]);
    $this->actingAs($owner)->get(route('workshops.public.show', $unverified))->assertOk()
        ->assertSee('noindex')
        ->assertDontSee('"@type":"AutoRepair"');
});

test('robots.txt bloquea las zonas privadas y apunta al mapa del sitio', function () {
    $this->get('/robots.txt')->assertOk()
        ->assertSee('User-agent: *')
        ->assertSee('Disallow: /admin')
        ->assertSee('Disallow: /vehicles')
        ->assertSee('Disallow: /dashboard')
        ->assertSee('Sitemap: '.url('/sitemap.xml'));
});

test('el mapa del sitio añade modelos y talleres con contenido y excluye los vacíos', function () {
    $author = User::factory()->create();
    ForumTopic::create([
        'user_id' => $author->id, 'category' => 'averias', 'brand' => 'Seat', 'model' => 'León',
        'title' => 'Tema con modelo', 'body' => 'Contenido para el mapa.', 'last_activity_at' => now(),
    ]);
    $garage = Garage::factory()->create(['user_id' => $author->id]);
    $car = Vehicle::factory()->create(['garage_id' => $garage->id, 'brand' => 'Renault', 'model' => 'Clio', 'is_active' => true]);
    ClubCar::create(['vehicle_id' => $car->id, 'user_id' => $author->id]);

    $full = Workshop::factory()->create(['name' => 'Taller Con Contenido', 'is_verified' => true]);
    $empty = Workshop::factory()->create([
        'name' => 'Taller Vacío', 'is_verified' => true, 'address' => null, 'city' => null, 'province' => null,
        'phone' => null, 'email' => null, 'website' => null, 'opening_hours' => null, 'description' => null,
        'services' => [], 'brands' => [], 'user_id' => null,
    ]);

    $this->get('/sitemap.xml')->assertOk()
        ->assertSee(route('models.show', ['brand' => 'seat', 'model' => 'leon']))
        ->assertSee(route('models.show', ['brand' => 'renault', 'model' => 'clio']))
        ->assertDontSee(route('models.show', ['brand' => 'seat', 'model' => 'ibiza']))
        ->assertSee(route('workshops.public.show', $full))
        ->assertDontSee(route('workshops.public.show', $empty));
});
