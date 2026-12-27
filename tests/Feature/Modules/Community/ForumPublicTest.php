<?php

use App\Models\User;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\ContentReport;
use App\Modules\Community\Models\ForumPhoto;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Community\Models\ForumTopicFollow;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Storage::fake('local');

    $this->author = User::factory()->create(['name' => 'María García López', 'email' => 'maria@example.test']);
    $this->other = User::factory()->create(['name' => 'Carlos Ruiz', 'email' => 'carlos@example.test']);

    $garage = Garage::factory()->create(['user_id' => $this->author->id]);
    $vehicle = Vehicle::factory()->create([
        'garage_id' => $garage->id, 'brand' => 'Seat', 'model' => 'León', 'plate' => '1234ABC',
        'current_km' => 187654, 'is_active' => true,
    ]);
    ClubCar::create(['vehicle_id' => $vehicle->id, 'user_id' => $this->author->id, 'body' => 'Mi León.']);

    $this->topic = ForumTopic::create([
        'user_id' => $this->author->id, 'category' => 'averias', 'brand' => 'Seat', 'model' => 'León',
        'title' => 'Tirones en frío al arrancar', 'body' => 'El coche tiembla a 2.000 vueltas y pierde aceite por la junta.',
        'last_activity_at' => now(),
    ]);
});

test('el indice y el tema se leen sin sesion, con titulo, descripcion y direccion legible', function () {
    $reply = $this->topic->replies()->create(['user_id' => $this->author->id, 'body' => 'Mira la bobina de encendido.']);
    $hiddenReply = $this->topic->replies()->create(['user_id' => $this->author->id, 'body' => 'Esto no debe verse.']);
    $hiddenReply->forceFill(['hidden_at' => now()])->save();

    $hiddenTopic = ForumTopic::create([
        'user_id' => $this->author->id, 'category' => 'general', 'title' => 'Tema oculto por moderacion',
        'body' => 'Contenido que no debe salir.', 'last_activity_at' => now(),
    ]);
    $hiddenTopic->forceFill(['hidden_at' => now()])->save();

    expect(route('community.show', $this->topic, false))->toBe('/community/tirones-en-frio-al-arrancar');

    $index = $this->get(route('community.index'))->assertOk();
    $index->assertInertia(fn ($page) => $page
        ->component('Community/Index')
        ->has('topics.data', 1)
        ->where('topics.data.0.id', $this->topic->id)
        ->where('topics.data.0.slug', 'tirones-en-frio-al-arrancar')
        ->where('topics.data.0.author', 'María')
        ->where('meta.title', 'Foro de coches · GarageOS'));
    $index->assertDontSee(['Tema oculto por moderacion', 'María García López', 'maria@example.test', '1234ABC']);

    $indexHead = (string) str($index->getContent())->before('</head>');
    expect($indexHead)
        ->toContain('<meta name="description" content="Preguntas y respuestas sobre averías')
        ->toContain('<meta property="og:title" content="Foro de coches · GarageOS">')
        ->not->toContain('noindex');

    $show = $this->get(route('community.show', $this->topic))->assertOk();
    $show->assertInertia(fn ($page) => $page
        ->component('Community/Show')
        ->where('topic.slug', 'tirones-en-frio-al-arrancar')
        ->where('topic.author', 'María')
        ->where('topic.car', ['name' => 'Seat León'])
        ->where('topic.mine', false)
        ->where('topic.following', false)
        ->where('topic.can_mark_solution', false)
        ->has('replies.data', 1)
        ->where('replies.data.0.id', $reply->id)
        ->where('replies.data.0.author', 'María')
        ->where('replies.data.0.car', ['name' => 'Seat León'])
        ->where('replies.data.0.mine', false)
        ->where('canModerate', false)
        ->where('meta.title', 'Tirones en frío al arrancar · Foro de GarageOS')
        ->where('meta.description', 'El coche tiembla a 2.000 vueltas y pierde aceite por la junta.'));
    $show->assertDontSee(['María García López', 'carlos@example.test', 'maria@example.test', '1234ABC', '187654', 'Esto no debe verse.']);

    $showHead = (string) str($show->getContent())->before('</head>');
    expect($showHead)
        ->toContain('<meta property="og:title" content="Tirones en frío al arrancar · Foro de GarageOS">')
        ->toContain('<meta name="description" content="El coche tiembla a 2.000 vueltas')
        ->not->toContain('noindex');

    $this->get(route('community.show', $hiddenTopic->slug))->assertNotFound();

    $this->get('/community/'.$this->topic->id)
        ->assertRedirect(route('community.show', $this->topic));
    $this->get('/community/'.$hiddenTopic->id)->assertNotFound();

    $this->get(route('community.index', ['search' => 'bobina']))->assertInertia(fn ($page) => $page->has('topics.data', 0));
    $this->get(route('community.index', ['category' => 'averias']))->assertInertia(fn ($page) => $page->has('topics.data', 1));
    $this->get(route('community.index', ['category' => 'inventada']))->assertSessionHasErrors('category');
});

test('escribir, seguir, marcar y denunciar piden cuenta y despues vuelven al tema', function () {
    $reply = $this->topic->replies()->create(['user_id' => $this->author->id, 'body' => 'Mira la bobina.']);

    $this->get(route('community.create'))->assertRedirect(route('login'));
    $this->post(route('community.store'), [
        'category' => 'general', 'title' => 'Tema de invitado', 'body' => 'No debería publicarse sin cuenta.',
    ])->assertRedirect(route('login'));
    $this->post(route('community.replies.store', $this->topic), ['body' => 'Respuesta de invitado'])->assertRedirect(route('login'));
    $this->post(route('community.reports.store'), ['type' => 'topic', 'id' => $this->topic->id, 'reason' => 'Spam'])->assertRedirect(route('login'));
    $this->post(route('community.follow', $this->topic))->assertRedirect(route('login'));
    $this->delete(route('community.unfollow', $this->topic))->assertRedirect(route('login'));
    $this->put(route('community.solution.update', $this->topic), ['reply_id' => $reply->id])->assertRedirect(route('login'));
    $this->delete(route('community.solution.destroy', $this->topic))->assertRedirect(route('login'));
    $this->get(route('community.edit', $this->topic))->assertRedirect(route('login'));

    expect(ForumTopic::count())->toBe(1)
        ->and($this->topic->replies()->count())->toBe(1)
        ->and(ContentReport::count())->toBe(0)
        ->and(ForumTopicFollow::count())->toBe(0)
        ->and($this->topic->fresh()->solution_reply_id)->toBeNull();

    $enter = route('community.enter', $this->topic);
    expect($enter)->toEndWith('/community/tirones-en-frio-al-arrancar/entrar');

    $this->get($enter)->assertRedirect(route('login'));
    $this->post(route('login'), ['email' => $this->other->email, 'password' => 'password'])->assertRedirect($enter);
    $this->get($enter)->assertRedirect(route('community.show', $this->topic));
});

test('las fotos del foro se sirven en publico pero las de temas y respuestas ocultos no', function () {
    $this->topic->addPhotos([UploadedFile::fake()->image('motor.jpg')]);
    $photo = $this->topic->photos()->first();
    $url = route('community.photos.show', $photo);

    expect($this->topic->photoList()[0]['url'])->toBe($url);
    $this->get($url)->assertOk();

    $this->topic->forceFill(['hidden_at' => now()])->save();
    $this->get($url)->assertNotFound();

    $moderator = User::factory()->create()->assignRole(Role::findOrCreate('admin'));
    actingAs($moderator)->get($url)->assertOk();
    auth()->logout();

    $visible = ForumTopic::create([
        'user_id' => $this->author->id, 'category' => 'general', 'title' => 'Tema visible con respuesta',
        'body' => 'Respuesta con foto.', 'last_activity_at' => now(),
    ]);
    $reply = $visible->replies()->create(['user_id' => $this->author->id, 'body' => 'Aquí está la foto.']);
    $reply->addPhotos([UploadedFile::fake()->image('pieza.jpg')]);
    $replyPhoto = $reply->photos()->first();

    $this->get(route('community.photos.show', $replyPhoto))->assertOk();

    $reply->forceFill(['hidden_at' => now()])->save();
    $this->get(route('community.photos.show', $replyPhoto))->assertNotFound();

    $reply->forceFill(['hidden_at' => null])->save();
    $visible->forceFill(['hidden_at' => now()])->save();
    $this->get(route('community.photos.show', $replyPhoto))->assertNotFound();
});

test('las rutas publicas del foro tienen limite de peticiones', function () {
    for ($i = 0; $i < 60; $i++) {
        $this->get(route('community.index'))->assertOk();
    }

    $this->get(route('community.index'))->assertStatus(429);
});

test('el mapa del sitio lleva el foro visible y no los temas ocultos', function () {
    $hidden = ForumTopic::create([
        'user_id' => $this->author->id, 'category' => 'general', 'title' => 'Oculto en el mapa',
        'body' => 'No debe salir en el mapa del sitio.', 'last_activity_at' => now(),
    ]);
    $hidden->forceFill(['hidden_at' => now()])->save();

    $this->get('/sitemap.xml')->assertOk()
        ->assertSee(route('community.index'))
        ->assertSee(route('community.show', $this->topic))
        ->assertDontSee(route('community.show', $hidden));
});
