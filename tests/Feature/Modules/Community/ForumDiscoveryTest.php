<?php

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Community\Models\ForumReplyHelpfulVote;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Community\Models\ForumTopicFollow;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

function temaForo(User $user, array $attributes = []): ForumTopic
{
    return ForumTopic::create([
        'user_id' => $user->id,
        'category' => 'averias',
        'title' => 'Tema de prueba',
        'body' => 'Contenido del tema de prueba.',
        'last_activity_at' => now(),
        ...$attributes,
    ]);
}

function idsDeTemas($topics, array $ids): bool
{
    $actual = collect($topics)->pluck('id')->sort()->values()->all();
    $expected = collect($ids)->sort()->values()->all();

    return $actual === $expected;
}

beforeEach(function () {
    $this->author = User::factory()->create();
    $this->other = User::factory()->create();
    $this->third = User::factory()->create();
    $this->moderator = User::factory()->create()->assignRole(Role::findOrCreate('admin'));
});

test('sin respuesta, mis temas y que sigo se combinan con los filtros y nunca enseñan temas ocultos', function () {
    $unanswered = temaForo($this->author, ['title' => 'Sin respuestas', 'category' => 'averias', 'brand' => 'Seat']);
    $answered = temaForo($this->author, ['title' => 'Con respuestas', 'category' => 'general', 'brand' => 'Seat']);
    $answered->replies()->create(['user_id' => $this->other->id, 'body' => 'Una respuesta.']);
    $answered->refreshActivity();
    $otherUnanswered = temaForo($this->other, ['title' => 'Sin respuestas de otro', 'category' => 'general', 'brand' => 'Seat']);
    $followed = temaForo($this->other, ['title' => 'Seguido sin respuestas', 'category' => 'averias']);
    $unfollowed = temaForo($this->other, ['title' => 'Dejado de seguir sin respuestas', 'category' => 'averias']);
    $hidden = temaForo($this->author, ['title' => 'Oculto sin respuestas', 'category' => 'averias']);
    $hidden->forceFill(['hidden_at' => now()])->save();

    ForumTopicFollow::create(['topic_id' => $followed->id, 'user_id' => $this->author->id, 'following' => true]);
    ForumTopicFollow::create(['topic_id' => $answered->id, 'user_id' => $this->author->id, 'following' => true]);
    ForumTopicFollow::create(['topic_id' => $unfollowed->id, 'user_id' => $this->author->id, 'following' => false]);

    $unansweredIds = [$unanswered->id, $otherUnanswered->id, $followed->id, $unfollowed->id];
    $visibleIds = [...$unansweredIds, $answered->id];

    $this->get(route('community.index', ['unanswered' => 1]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('filters.unanswered', true)
            ->where('filters.mine', false)
            ->where('filters.following', false)
            ->where('topics.data', fn ($topics) => idsDeTemas($topics, $unansweredIds)));

    $this->get(route('community.index', ['mine' => 1, 'following' => 1]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('filters.mine', false)
            ->where('filters.following', false)
            ->where('topics.data', fn ($topics) => idsDeTemas($topics, $visibleIds)));

    actingAs($this->author);

    $this->get(route('community.index', ['mine' => 1]))
        ->assertInertia(fn ($page) => $page
            ->where('filters.mine', true)
            ->where('topics.data', fn ($topics) => idsDeTemas($topics, [$unanswered->id, $answered->id])));

    $this->get(route('community.index', ['mine' => 1, 'category' => 'general']))
        ->assertInertia(fn ($page) => $page
            ->where('topics.data', fn ($topics) => idsDeTemas($topics, [$answered->id])));

    $this->get(route('community.index', ['following' => 1]))
        ->assertInertia(fn ($page) => $page
            ->where('filters.following', true)
            ->where('topics.data', fn ($topics) => idsDeTemas($topics, [$followed->id, $answered->id])));

    $this->get(route('community.index', ['following' => 1, 'unanswered' => 1]))
        ->assertInertia(fn ($page) => $page
            ->where('topics.data', fn ($topics) => idsDeTemas($topics, [$followed->id])));

    $this->get(route('community.index', ['mine' => 1, 'following' => 1]))
        ->assertInertia(fn ($page) => $page
            ->where('topics.data', fn ($topics) => idsDeTemas($topics, [$answered->id])));

    $this->get(route('community.index', ['unanswered' => 1, 'brand' => 'Seat']))
        ->assertInertia(fn ($page) => $page
            ->where('topics.data', fn ($topics) => idsDeTemas($topics, [$unanswered->id, $otherUnanswered->id])));

    $this->get(route('community.index', ['unanswered' => 1, 'category' => 'averias']))
        ->assertInertia(fn ($page) => $page
            ->where('topics.data', fn ($topics) => idsDeTemas($topics, [$unanswered->id, $followed->id, $unfollowed->id])));

    $this->get(route('community.index', ['unanswered' => 'quizas']))
        ->assertSessionHasErrors('unanswered');
});

test('al escribir el título sugiere hasta 5 temas visibles parecidos y prioriza la misma marca y modelo', function () {
    $sameCar = temaForo($this->author, ['title' => 'Tirones en frío al arrancar', 'brand' => 'Seat', 'model' => 'León']);
    $sameBrand = temaForo($this->author, ['title' => 'Tirones de motor en frío', 'brand' => 'Seat', 'model' => 'Ibiza']);
    $otherCar = temaForo($this->author, ['title' => 'Tirones en frío con otro coche', 'brand' => 'BMW', 'model' => 'Serie 1']);
    $byBody = temaForo($this->author, ['title' => 'Fallo raro', 'body' => 'Tiene tirones en frío al arrancar el motor.', 'brand' => 'Audi', 'model' => 'A3']);
    $unrelated = temaForo($this->author, ['title' => 'Cambio de aceite', 'body' => 'Nada que ver.']);
    $hidden = temaForo($this->author, ['title' => 'Tirones en frío ocultos', 'brand' => 'Seat', 'model' => 'León']);
    $hidden->forceFill(['hidden_at' => now()])->save();

    $response = $this->get(route('community.similar', ['title' => 'Tirones en frío', 'brand' => 'Seat', 'model' => 'León']))
        ->assertOk()
        ->assertJsonCount(4, 'topics')
        ->assertJsonPath('topics.0.id', $sameCar->id)
        ->assertJsonPath('topics.0.url', route('community.show', $sameCar))
        ->assertJsonPath('topics.1.id', $sameBrand->id);

    $ids = collect($response->json('topics'))->pluck('id')->all();
    expect($ids)->toContain($otherCar->id)
        ->toContain($byBody->id)
        ->not->toContain($hidden->id)
        ->not->toContain($unrelated->id);

    for ($i = 1; $i <= 6; $i++) {
        temaForo($this->author, ['title' => "Tirones en frío número {$i}"]);
    }

    $this->get(route('community.similar', ['title' => 'Tirones en frío', 'brand' => 'Seat', 'model' => 'León']))
        ->assertOk()
        ->assertJsonCount(5, 'topics')
        ->assertJsonPath('topics.0.id', $sameCar->id);

    $excluded = $this->get(route('community.similar', [
        'title' => 'Tirones en frío', 'brand' => 'Seat', 'model' => 'León', 'exclude' => $sameCar->id,
    ]))->assertOk();

    expect(collect($excluded->json('topics'))->pluck('id')->all())->not->toContain($sameCar->id);

    $this->getJson(route('community.similar'))->assertStatus(422)->assertJsonValidationErrors('title');
    $this->getJson(route('community.similar', ['title' => 'a']))->assertJsonValidationErrors('title');
    $this->getJson(route('community.similar', ['title' => 'de la']))->assertOk()->assertJsonCount(0, 'topics');
});

test('las sugerencias de temas tienen límite de peticiones', function () {
    for ($i = 0; $i < 30; $i++) {
        $this->getJson(route('community.similar', ['title' => 'Tirones en frío']))->assertOk();
    }

    $this->getJson(route('community.similar', ['title' => 'Tirones en frío']))->assertStatus(429);
});

test('me ha servido admite un voto por usuario, se puede quitar y el contador se ve sin sesión', function () {
    $topic = temaForo($this->author, ['title' => 'Tema con votos']);
    $first = $topic->replies()->create(['user_id' => $this->other->id, 'body' => 'Primera respuesta.']);
    $first->forceFill(['created_at' => now()->subMinutes(5)])->save();
    $second = $topic->replies()->create(['user_id' => $this->author->id, 'body' => 'Segunda respuesta.']);
    $second->forceFill(['created_at' => now()->subMinute()])->save();
    $topic->refreshActivity();

    $this->get(route('community.show', $topic))
        ->assertInertia(fn ($page) => $page
            ->where('replies.data.0.id', $first->id)
            ->where('replies.data.0.helpful_count', 0)
            ->where('replies.data.0.helpful', false)
            ->where('replies.data.1.id', $second->id));

    $this->post(route('community.replies.helpful.store', $first))->assertRedirect(route('login'));
    $this->delete(route('community.replies.helpful.destroy', $first))->assertRedirect(route('login'));
    expect(ForumReplyHelpfulVote::count())->toBe(0);

    actingAs($this->third);
    $this->post(route('community.replies.helpful.store', $first))->assertSessionHasNoErrors();
    $this->post(route('community.replies.helpful.store', $first))->assertSessionHasNoErrors();
    expect(ForumReplyHelpfulVote::where('reply_id', $first->id)->count())->toBe(1);

    actingAs($this->author);
    $this->post(route('community.replies.helpful.store', $first))->assertSessionHasNoErrors();
    expect(ForumReplyHelpfulVote::where('reply_id', $first->id)->count())->toBe(2);

    actingAs($this->other);
    $this->post(route('community.replies.helpful.store', $first))->assertForbidden();
    $this->delete(route('community.replies.helpful.destroy', $first))->assertForbidden();
    expect(ForumReplyHelpfulVote::where('reply_id', $first->id)->count())->toBe(2);

    actingAs($this->third);
    $this->get(route('community.show', $topic))
        ->assertInertia(fn ($page) => $page
            ->where('replies.data.0.helpful_count', 2)
            ->where('replies.data.0.helpful', true)
            ->where('replies.data.1.helpful_count', 0)
            ->where('replies.data.1.helpful', false));

    $this->delete(route('community.replies.helpful.destroy', $first))->assertSessionHasNoErrors();
    $this->delete(route('community.replies.helpful.destroy', $first))->assertSessionHasNoErrors();
    expect(ForumReplyHelpfulVote::where('reply_id', $first->id)->count())->toBe(1);

    $this->post(route('community.replies.helpful.store', $second))->assertSessionHasNoErrors();

    auth()->logout();
    $this->get(route('community.show', $topic))
        ->assertInertia(fn ($page) => $page
            ->where('replies.data.0.id', $first->id)
            ->where('replies.data.0.helpful_count', 1)
            ->where('replies.data.0.helpful', false)
            ->where('replies.data.1.id', $second->id)
            ->where('replies.data.1.helpful_count', 1));

    expect(Notification::where('user_id', $this->other->id)->count())->toBe(0)
        ->and(Notification::where('type', 'comunidad')->count())->toBe(0);
});

test('no se vota en respuestas ocultas ni en temas ocultos y la solución enseña el contador', function () {
    $topic = temaForo($this->author, ['title' => 'Tema con solución']);
    $reply = $topic->replies()->create(['user_id' => $this->other->id, 'body' => 'La respuesta buena.']);
    $topic->forceFill(['solution_reply_id' => $reply->id])->save();
    $topic->refreshActivity();

    actingAs($this->third)->post(route('community.replies.helpful.store', $reply))->assertSessionHasNoErrors();
    $this->get(route('community.show', $topic))
        ->assertInertia(fn ($page) => $page
            ->where('solution.id', $reply->id)
            ->where('solution.helpful_count', 1)
            ->where('solution.helpful', true)
            ->where('replies.data.0.helpful_count', 1)
            ->where('replies.data.0.helpful', true));

    actingAs($this->moderator)->put(route('community.visibility', ['type' => 'reply', 'id' => $reply->id]), ['hidden' => true]);
    actingAs($this->third)->post(route('community.replies.helpful.store', $reply))->assertNotFound();
    $this->delete(route('community.replies.helpful.destroy', $reply))->assertNotFound();

    $hiddenTopic = temaForo($this->author, ['title' => 'Tema oculto']);
    $hiddenReply = $hiddenTopic->replies()->create(['user_id' => $this->other->id, 'body' => 'Respuesta en tema oculto.']);
    $hiddenTopic->forceFill(['hidden_at' => now()])->save();
    actingAs($this->third)->post(route('community.replies.helpful.store', $hiddenReply))->assertNotFound();

    expect(ForumReplyHelpfulVote::count())->toBe(1);
});

test('sugiere temas parecidos sin tildes ni mayúsculas', function () {
    $sameCar = temaForo($this->author, ['title' => 'Fallo de batería al arrancar', 'brand' => 'Seat', 'model' => 'León']);
    $otherCar = temaForo($this->author, ['title' => 'Fallo de batería en otro coche', 'brand' => 'Seat', 'model' => 'Ibiza']);
    temaForo($this->author, ['title' => 'Cambio de aceite', 'body' => 'Nada que ver.']);

    $this->get(route('community.similar', ['title' => 'BATERIA', 'brand' => 'SEAT', 'model' => 'LEON']))
        ->assertOk()
        ->assertJsonCount(2, 'topics')
        ->assertJsonPath('topics.0.id', $sameCar->id)
        ->assertJsonPath('topics.1.id', $otherCar->id);
});
