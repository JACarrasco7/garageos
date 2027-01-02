<?php

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Community\Models\ContentReport;
use App\Modules\Community\Models\ForumReply;
use App\Modules\Community\Models\ForumTopic;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->author = User::factory()->create();
    $this->other = User::factory()->create();
    $this->moderator = User::factory()->create()->assignRole(Role::findOrCreate('admin'));
    $this->data = ['category' => 'averias', 'brand' => 'Seat', 'model' => 'León', 'title' => 'Tirones en frío', 'body' => 'Pasa a 2.000 vueltas.'];

    actingAs($this->author)->post(route('community.store'), $this->data)->assertSessionHasNoErrors();
    $this->topic = ForumTopic::sole();
});

test('se busca, se filtra y se responde, y el autor recibe el aviso', function () {
    actingAs($this->other);

    foreach ([['search' => 'TIRONES'], ['brand' => 'seat'], ['category' => 'averias']] as $filters) {
        $this->get(route('community.index', $filters))->assertInertia(fn ($page) => $page->has('topics.data', 1));
    }
    $this->get(route('community.index', ['category' => 'general']))->assertInertia(fn ($page) => $page->has('topics.data', 0));

    $this->post(route('community.replies.store', $this->topic), ['body' => 'Mira la bobina.'])->assertSessionHasNoErrors();

    $this->get(route('community.show', $this->topic))
        ->assertInertia(fn ($page) => $page->where('topic.replies_count', 1)->where('replies.data.0.mine', true))
        ->assertDontSee($this->author->email);
    expect(Notification::where('user_id', $this->author->id)->where('type', 'comunidad')->count())->toBe(1);
});

test('cada uno edita solo lo suyo y un tema con respuestas no se borra', function () {
    $reply = $this->topic->replies()->create(['user_id' => $this->other->id, 'body' => 'Mira la bobina.']);

    actingAs($this->other)->put(route('community.update', $this->topic), $this->data)->assertForbidden();
    actingAs($this->author)->put(route('community.replies.update', $reply), ['body' => 'Cambiada'])->assertForbidden();
    $this->delete(route('community.destroy', $this->topic))->assertSessionHas('error');

    actingAs($this->other)->delete(route('community.replies.destroy', $reply))->assertSessionHasNoErrors();
    actingAs($this->author)->delete(route('community.destroy', $this->topic));

    expect(ForumTopic::count())->toBe(0);
});

test('una denuncia llega a moderación, y lo oculto desaparece', function () {
    actingAs($this->other)->post(route('community.reports.store'), ['type' => 'topic', 'id' => $this->topic->id, 'reason' => 'Publicidad']);
    $this->post(route('community.reports.store'), ['type' => 'topic', 'id' => $this->topic->id, 'reason' => 'Otra vez']);
    expect(ContentReport::count())->toBe(1);

    $this->get(route('community.reports.index'))->assertForbidden();
    $this->put(route('community.visibility', ['type' => 'topic', 'id' => $this->topic->id]), ['hidden' => true])->assertForbidden();

    actingAs($this->moderator)->get(route('community.reports.index'))->assertInertia(fn ($page) => $page->has('reports', 1));
    $this->put(route('community.visibility', ['type' => 'topic', 'id' => $this->topic->id]), ['hidden' => true]);

    actingAs($this->other)->get(route('community.show', $this->topic))->assertNotFound();
    $this->get(route('community.index'))->assertInertia(fn ($page) => $page->has('topics.data', 0));
    $this->post(route('community.replies.store', $this->topic), ['body' => 'Hola'])->assertNotFound();
    actingAs($this->author)->put(route('community.update', $this->topic), $this->data)->assertForbidden();
    expect(ContentReport::whereNull('resolved_at')->count())->toBe(0);
});

test('una denuncia sin motivo o demasiado larga no se guarda y avisa en español', function () {
    actingAs($this->other);

    $this->post(route('community.reports.store'), ['type' => 'topic', 'id' => $this->topic->id, 'reason' => ''])
        ->assertSessionHasErrors(['reason' => 'Falta el motivo.']);

    $this->post(route('community.reports.store'), ['type' => 'topic', 'id' => $this->topic->id, 'reason' => str_repeat('a', 501)])
        ->assertSessionHasErrors(['reason' => 'El motivo no puede tener más de 500 caracteres.']);

    expect(ContentReport::count())->toBe(0);
});

test('al enviar una denuncia avisa de que se ha enviado', function () {
    actingAs($this->other)
        ->post(route('community.reports.store'), ['type' => 'topic', 'id' => $this->topic->id, 'reason' => 'Publicidad'])
        ->assertSessionHas('success', 'Denuncia enviada');
});

test('un tema cerrado no admite respuestas', function () {
    actingAs($this->moderator)->put(route('community.lock', $this->topic), ['locked' => true]);
    actingAs($this->other)->post(route('community.replies.store', $this->topic), ['body' => 'Hola'])->assertSessionHas('error');

    expect(ForumReply::count())->toBe(0);
});

test('al borrar una cuenta, sus temas siguen sin su nombre', function () {
    $this->author->delete();

    actingAs($this->other)->get(route('community.show', $this->topic))
        ->assertInertia(fn ($page) => $page->where('topic.author', 'Cuenta borrada')->where('topic.mine', false));
});

test('flujo completo: se denuncia una respuesta y un moderador la oculta para todos', function () {
    $reply = $this->topic->replies()->create(['user_id' => $this->author->id, 'body' => 'Respuesta ofensiva']);

    actingAs($this->other)
        ->post(route('community.reports.store'), ['type' => 'reply', 'id' => $reply->id, 'reason' => 'Insultos'])
        ->assertSessionHas('success', 'Denuncia enviada');

    actingAs($this->other)->get(route('community.show', $this->topic))
        ->assertInertia(fn ($page) => $page->has('replies.data', 1));

    actingAs($this->other)->get(route('community.reports.index'))->assertForbidden();
    actingAs($this->moderator)->get(route('community.reports.index'))->assertInertia(fn ($page) => $page
        ->has('reports', 1)
        ->where('reports.0.type', 'reply')
        ->where('reports.0.reason', 'Insultos')
        ->where('reports.0.body', 'Respuesta ofensiva'));

    actingAs($this->moderator)
        ->put(route('community.visibility', ['type' => 'reply', 'id' => $reply->id]), ['hidden' => true])
        ->assertSessionHas('success', 'Oculto para todos.');

    expect($reply->fresh()->hidden_at)->not->toBeNull()
        ->and(ContentReport::whereNull('resolved_at')->count())->toBe(0);

    actingAs($this->other)->get(route('community.show', $this->topic))
        ->assertInertia(fn ($page) => $page->has('replies.data', 0));
    actingAs($this->other)
        ->post(route('community.reports.store'), ['type' => 'reply', 'id' => $reply->id, 'reason' => 'Otra'])
        ->assertNotFound();
});

test('el foro busca sin tildes ni mayúsculas y escapa los comodines', function () {
    $author = User::factory()->create();
    ForumTopic::create([
        'user_id' => $author->id, 'category' => 'averias', 'title' => 'Cambio de batería', 'body' => 'Se cambia cada cuatro años.', 'last_activity_at' => now(),
    ]);
    ForumTopic::create([
        'user_id' => $author->id, 'category' => 'general', 'title' => 'Bateria sin tilde', 'body' => 'Otra batería.', 'last_activity_at' => now(),
    ]);
    ForumTopic::create([
        'user_id' => $author->id, 'category' => 'general', 'title' => '100% aceite', 'body' => 'Con comodín.', 'last_activity_at' => now(),
    ]);
    ForumTopic::create([
        'user_id' => $author->id, 'category' => 'general', 'title' => '100 grados', 'body' => 'Sin comodín.', 'last_activity_at' => now(),
    ]);

    actingAs($this->other);

    $this->get(route('community.index', ['search' => 'bateria']))
        ->assertInertia(fn ($page) => $page->has('topics.data', 2));
    $this->get(route('community.index', ['search' => 'BATERÍA']))
        ->assertInertia(fn ($page) => $page->has('topics.data', 2));
    $this->get(route('community.index', ['search' => '100%']))
        ->assertInertia(fn ($page) => $page->has('topics.data', 1)->where('topics.data.0.title', '100% aceite'));
});
