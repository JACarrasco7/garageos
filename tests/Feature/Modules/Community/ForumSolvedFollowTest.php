<?php

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Community\Models\ForumReply;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Community\Models\ForumTopicFollow;
use App\Modules\Community\Services\ForumReplyNotifier;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\travelTo;

beforeEach(function () {
    $this->author = User::factory()->create();
    $this->other = User::factory()->create();
    $this->follower = User::factory()->create();
    $this->moderator = User::factory()->create()->assignRole(Role::findOrCreate('admin'));
    $this->data = ['category' => 'averias', 'brand' => 'Seat', 'model' => 'Leon', 'title' => 'Tirones en frio', 'body' => 'Pasa a 2.000 vueltas.'];

    actingAs($this->author)->post(route('community.store'), $this->data)->assertSessionHasNoErrors();
    $this->topic = ForumTopic::sole();
});

function responder(ForumTopic $topic, User $user, string $body = 'Mira la bobina.'): ForumReply
{
    actingAs($user)->post(route('community.replies.store', $topic), ['body' => $body])->assertSessionHasNoErrors();

    return $topic->replies()->latest('id')->firstOrFail();
}

function temaNuevo(User $author, string $title = 'Otro tema'): ForumTopic
{
    actingAs($author)->post(route('community.store'), [
        'category' => 'general', 'title' => $title, 'body' => 'Un tema distinto para probar.',
    ])->assertSessionHasNoErrors();

    return ForumTopic::where('title', $title)->sole();
}

test('el autor marca una respuesta como solucion, se destaca y se filtra, y puede quitarla', function () {
    $now = now();
    travelTo($now->copy()->subMinutes(5));
    $unsolved = temaNuevo($this->other, 'Sin resolver');
    travelTo($now);

    $reply = responder($this->topic, $this->other);

    actingAs($this->author)->put(route('community.solution.update', $this->topic), ['reply_id' => $reply->id])
        ->assertSessionHasNoErrors();
    expect($this->topic->fresh()->solution_reply_id)->toBe($reply->id);

    actingAs($this->follower)->get(route('community.index'))
        ->assertInertia(fn ($page) => $page->where('topics.data.0.id', $this->topic->id)->where('topics.data.0.solved', true));
    $this->get(route('community.index', ['solved' => 1]))
        ->assertInertia(fn ($page) => $page->has('topics.data', 1)->where('topics.data.0.id', $this->topic->id));

    $this->get(route('community.index', ['solved' => 1, 'category' => 'general']))
        ->assertInertia(fn ($page) => $page->has('topics.data', 0));
    expect($unsolved->fresh()->isSolved())->toBeFalse();

    $this->get(route('community.show', $this->topic))
        ->assertInertia(fn ($page) => $page
            ->where('topic.solved', true)
            ->where('topic.can_mark_solution', false)
            ->where('solution.id', $reply->id)
            ->where('replies.data.0.solution', true));

    actingAs($this->author)->delete(route('community.solution.destroy', $this->topic))->assertSessionHasNoErrors();
    expect($this->topic->fresh()->solution_reply_id)->toBeNull();

    $this->get(route('community.show', $this->topic))
        ->assertInertia(fn ($page) => $page->where('topic.solved', false)->where('solution', null));
    $this->get(route('community.index', ['solved' => 1]))
        ->assertInertia(fn ($page) => $page->has('topics.data', 0));
});

test('un moderador tambien marca, pero un usuario ajeno no, y la respuesta debe ser de ese tema', function () {
    $reply = responder($this->topic, $this->other);
    $otherTopic = temaNuevo($this->other, 'Tema ajeno');
    $foreignReply = responder($otherTopic, $this->follower);

    actingAs($this->follower)->put(route('community.solution.update', $this->topic), ['reply_id' => $reply->id])
        ->assertForbidden();
    expect($this->topic->fresh()->solution_reply_id)->toBeNull();

    actingAs($this->author)->put(route('community.solution.update', $this->topic), ['reply_id' => $foreignReply->id])
        ->assertSessionHasErrors('reply_id');
    $this->put(route('community.solution.update', $this->topic), [])->assertSessionHasErrors('reply_id');
    $this->put(route('community.solution.update', $this->topic), ['reply_id' => 999999])->assertSessionHasErrors('reply_id');
    expect($this->topic->fresh()->solution_reply_id)->toBeNull();

    actingAs($this->moderator)->put(route('community.solution.update', $this->topic), ['reply_id' => $reply->id])
        ->assertSessionHasNoErrors();
    expect($this->topic->fresh()->solution_reply_id)->toBe($reply->id);

    actingAs($this->follower)->delete(route('community.solution.destroy', $this->topic))->assertForbidden();
    expect($this->topic->fresh()->solution_reply_id)->toBe($reply->id);
});

test('una respuesta oculta no se puede marcar y solo queda una solucion por tema', function () {
    $first = responder($this->topic, $this->other, 'Primera.');
    $second = responder($this->topic, $this->follower, 'Segunda.');

    actingAs($this->author)->put(route('community.solution.update', $this->topic), ['reply_id' => $first->id]);
    $this->put(route('community.solution.update', $this->topic), ['reply_id' => $second->id]);

    expect($this->topic->fresh()->solution_reply_id)->toBe($second->id);
    $this->get(route('community.show', $this->topic))
        ->assertInertia(fn ($page) => $page
            ->where('replies.data.0.solution', false)
            ->where('replies.data.1.solution', true)
            ->where('solution.id', $second->id));

    actingAs($this->moderator)->put(route('community.visibility', ['type' => 'reply', 'id' => $first->id]), ['hidden' => true]);
    actingAs($this->author)->put(route('community.solution.update', $this->topic), ['reply_id' => $first->id])
        ->assertSessionHasErrors('reply_id');
    expect($this->topic->fresh()->solution_reply_id)->toBe($second->id);
});

test('si se borra u oculta la respuesta marcada, el tema deja de estar resuelto', function () {
    $reply = responder($this->topic, $this->other);

    actingAs($this->author)->put(route('community.solution.update', $this->topic), ['reply_id' => $reply->id]);
    actingAs($this->other)->delete(route('community.replies.destroy', $reply))->assertSessionHasNoErrors();
    expect($this->topic->fresh()->solution_reply_id)->toBeNull()->and($this->topic->fresh()->isSolved())->toBeFalse();

    $another = responder($this->topic, $this->follower);
    actingAs($this->author)->put(route('community.solution.update', $this->topic), ['reply_id' => $another->id]);
    actingAs($this->moderator)->put(route('community.visibility', ['type' => 'reply', 'id' => $another->id]), ['hidden' => true]);

    expect($this->topic->fresh()->solution_reply_id)->toBeNull();
    actingAs($this->moderator)->get(route('community.show', $this->topic))
        ->assertInertia(fn ($page) => $page->where('topic.solved', false)->where('solution', null));
});

test('borrar u ocultar otra respuesta no quita la solucion elegida', function () {
    $solution = responder($this->topic, $this->other, 'La buena.');
    $spare = responder($this->topic, $this->follower, 'La que sobra.');
    $spareHidden = responder($this->topic, $this->follower, 'La que se oculta.');

    actingAs($this->author)->put(route('community.solution.update', $this->topic), ['reply_id' => $solution->id]);

    actingAs($this->follower)->delete(route('community.replies.destroy', $spare))->assertSessionHasNoErrors();
    actingAs($this->moderator)->put(route('community.visibility', ['type' => 'reply', 'id' => $spareHidden->id]), ['hidden' => true]);

    expect($this->topic->fresh()->solution_reply_id)->toBe($solution->id)
        ->and($this->topic->fresh()->isSolved())->toBeTrue();
});

test('autor y quien responde siguen el tema solos, y dejar de seguirlo se respeta al volver a responder', function () {
    expect(ForumTopicFollow::where('topic_id', $this->topic->id)->where('user_id', $this->author->id)->where('following', true)->exists())->toBeTrue();

    responder($this->topic, $this->other);
    expect(ForumTopicFollow::where('topic_id', $this->topic->id)->where('user_id', $this->other->id)->where('following', true)->exists())->toBeTrue();

    actingAs($this->other)->get(route('community.show', $this->topic))
        ->assertInertia(fn ($page) => $page->where('topic.following', true));
    $this->delete(route('community.unfollow', $this->topic));
    $this->get(route('community.show', $this->topic))
        ->assertInertia(fn ($page) => $page->where('topic.following', false));

    responder($this->topic, $this->other, 'Insisto.');
    expect(ForumTopicFollow::where('topic_id', $this->topic->id)->where('user_id', $this->other->id)->value('following'))->toBeFalse();

    $this->post(route('community.follow', $this->topic));
    expect(ForumTopicFollow::where('topic_id', $this->topic->id)->where('user_id', $this->other->id)->value('following'))->toBeTrue();

    actingAs($this->author)->delete(route('community.unfollow', $this->topic));
    $this->get(route('community.show', $this->topic))
        ->assertInertia(fn ($page) => $page->where('topic.following', false));
});

test('seguir un tema oculto no se puede', function () {
    $reply = responder($this->topic, $this->other);
    actingAs($this->moderator)->put(route('community.visibility', ['type' => 'topic', 'id' => $this->topic->id]), ['hidden' => true]);

    actingAs($this->follower)->post(route('community.follow', $this->topic))->assertNotFound();
    $this->delete(route('community.unfollow', $this->topic))->assertNotFound();
    expect(ForumTopicFollow::where('user_id', $this->follower->id)->exists())->toBeFalse();

    actingAs($this->author)->put(route('community.solution.update', $this->topic), ['reply_id' => $reply->id])->assertNotFound();
    expect($this->topic->fresh()->solution_reply_id)->toBeNull();

    actingAs($this->moderator)->put(route('community.solution.update', $this->topic), ['reply_id' => $reply->id])->assertSessionHasNoErrors();
    expect($this->topic->fresh()->solution_reply_id)->toBe($reply->id);
});

test('una respuesta nueva avisa a quien sigue el tema, no a quien la escribe ni a quien dejo de seguir', function () {
    actingAs($this->follower)->post(route('community.follow', $this->topic));

    responder($this->topic, $this->other);

    expect(Notification::where('user_id', $this->author->id)->where('type', 'comunidad')->count())->toBe(1)
        ->and(Notification::where('user_id', $this->follower->id)->where('type', 'comunidad')->count())->toBe(1)
        ->and(Notification::where('user_id', $this->other->id)->count())->toBe(0);

    $notification = Notification::where('user_id', $this->follower->id)->sole();
    expect($notification->data['url'])->toContain(route('community.show', $this->topic, false));

    actingAs($this->follower)->delete(route('community.unfollow', $this->topic));
    responder($this->topic, $this->other, 'Otra respuesta.');

    expect(Notification::where('user_id', $this->follower->id)->where('type', 'comunidad')->count())->toBe(1)
        ->and(Notification::where('user_id', $this->author->id)->where('type', 'comunidad')->count())->toBe(2);

    actingAs($this->author)->delete(route('community.unfollow', $this->topic));
    responder($this->topic, $this->other, 'Y otra mas.');

    expect(Notification::where('user_id', $this->author->id)->where('type', 'comunidad')->count())->toBe(2)
        ->and(Notification::where('user_id', $this->other->id)->count())->toBe(0);
});

test('el aviso de respuesta lleva el nombre corto de quien responde, no el apellido', function () {
    $this->other->forceFill(['name' => 'Beto Otro'])->save();
    actingAs($this->follower)->post(route('community.follow', $this->topic));

    responder($this->topic, $this->other);

    $notification = Notification::where('user_id', $this->follower->id)->sole();
    expect($notification->title)->toBe('Beto ha respondido a un tema que sigues')
        ->and($notification->title)->not->toContain('Otro');
});

test('si el tema esta oculto no se avisa a nadie', function () {
    actingAs($this->follower)->post(route('community.follow', $this->topic));
    $reply = $this->topic->replies()->create(['user_id' => $this->other->id, 'body' => 'Creada antes de ocultar.']);
    actingAs($this->moderator)->put(route('community.visibility', ['type' => 'topic', 'id' => $this->topic->id]), ['hidden' => true]);

    app(ForumReplyNotifier::class)->notifyFollowers($this->topic->fresh(), $this->other);
    expect(Notification::where('type', 'comunidad')->count())->toBe(0);

    actingAs($this->other)->post(route('community.replies.store', $this->topic), ['body' => 'Respuesta a un tema oculto.'])
        ->assertNotFound();

    expect($reply->fresh()->topic->hidden_at)->not->toBeNull()
        ->and(Notification::where('type', 'comunidad')->count())->toBe(0);
});

test('el foro sigue pidiendo cuenta para seguir y marcar soluciones', function () {
    $reply = responder($this->topic, $this->other);
    auth()->logout();

    $this->post(route('community.follow', $this->topic))->assertRedirect(route('login'));
    $this->delete(route('community.unfollow', $this->topic))->assertRedirect(route('login'));
    $this->put(route('community.solution.update', $this->topic), ['reply_id' => $reply->id])->assertRedirect(route('login'));
    $this->delete(route('community.solution.destroy', $this->topic))->assertRedirect(route('login'));

    expect($this->topic->fresh()->solution_reply_id)->toBeNull();
});
