<?php

use App\Models\User;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Vehicle\Models\Vehicle;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->other = User::factory()->create();

    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->owner))->create([
        'brand' => 'Seat',
        'model' => 'León',
        'plate' => '1234ABC',
        'current_km' => 50000,
        'fuel_type' => 'diesel',
        'commercial_name' => '2.0 TDI 150 CV',
    ]);
    $this->vehicle->specs()->create(['engine_cc' => 1968, 'power_hp' => 150]);

    $this->issue = $this->vehicle->issues()->create([
        'title' => 'Ruido al frenar',
        'description' => 'Chirrido en la rueda delantera derecha.',
        'reported_date' => '2026-03-01',
        'km' => 48000,
    ]);
    $this->topicData = [
        'category' => 'averias',
        'brand' => 'Seat',
        'model' => 'León',
        'engine' => '2.0 TDI 150 CV',
        'km' => 48000,
        'title' => 'Chirrido en las ruedas de delante',
        'body' => 'Chirrido en la rueda delantera derecha desde ayer.',
    ];
});

test('desde una avería se abre un tema con marca, modelo, motor y km puestos y sin matrícula', function () {
    actingAs($this->owner);

    $response = $this->get(route('community.create', ['issue' => $this->issue->id]))->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Community/Form')
        ->where('initial.issue_id', $this->issue->id)
        ->where('initial.category', 'averias')
        ->where('initial.brand', 'Seat')
        ->where('initial.model', 'León')
        ->where('initial.engine', '2.0 TDI 150 CV')
        ->where('initial.km', 48000)
        ->where('initial.title', 'Ruido al frenar')
        ->where('initial.body', 'Chirrido en la rueda delantera derecha.'));
    $response->assertDontSee(['1234ABC', $this->vehicle->vin]);

    $sinNombreComercial = Vehicle::factory()->for(Garage::factory()->for($this->owner))->create([
        'brand' => 'VW', 'model' => 'Golf', 'fuel_type' => 'diesel',
    ]);
    $sinNombreComercial->specs()->create(['engine_cc' => 1600, 'power_hp' => 115]);
    $issue = $sinNombreComercial->issues()->create([
        'title' => 'Tirones', 'reported_date' => '2026-03-01', 'km' => 120000,
    ]);

    $this->get(route('community.create', ['issue' => $issue->id]))
        ->assertInertia(fn ($page) => $page->where('initial.engine', '115 CV · 1.6 diésel'));

    actingAs($this->other)->get(route('community.create', ['issue' => $this->issue->id]))->assertNotFound();
    actingAs($this->owner)->get(route('community.create', ['issue' => 999999]))->assertNotFound();
});

test('publicar el tema desde la avería guarda el vínculo, el motor y los km, y no deja enlazar averías ajenas', function () {
    actingAs($this->owner)
        ->post(route('community.store'), [...$this->topicData, 'issue_id' => $this->issue->id])
        ->assertSessionHasNoErrors();

    $topic = ForumTopic::sole();
    expect($topic->vehicle_issue_id)->toBe($this->issue->id)
        ->and($topic->engine)->toBe('2.0 TDI 150 CV')
        ->and($topic->km)->toBe(48000);

    auth()->logout();
    $show = $this->get(route('community.show', $topic))->assertOk();
    $show->assertInertia(fn ($page) => $page
        ->where('topic.engine', '2.0 TDI 150 CV')
        ->where('topic.km', 48000)
        ->missing('topic.vehicle_issue_id')
        ->where('issue', null));
    $show->assertDontSee(['1234ABC', $this->issue->title]);

    actingAs($this->other)
        ->post(route('community.store'), [...$this->topicData, 'title' => 'Tema ajeno', 'issue_id' => $this->issue->id])
        ->assertSessionHasErrors('issue_id');
    expect(ForumTopic::count())->toBe(1);

    actingAs($this->owner)
        ->post(route('community.store'), [...$this->topicData, 'title' => 'Datos raros', 'km' => 'muchos', 'engine' => str_repeat('a', 81)])
        ->assertSessionHasErrors(['km', 'engine']);
    expect(ForumTopic::count())->toBe(1);

    $secondIssue = $this->vehicle->issues()->create([
        'title' => 'Fuga de aceite', 'reported_date' => '2026-03-02', 'km' => 49000,
    ]);
    actingAs($this->owner)->put(route('community.update', $topic), [
        ...$this->topicData,
        'title' => 'Chirrido en las ruedas de delante',
        'engine' => '2.0 TDI 150 CV revisado',
        'issue_id' => $secondIssue->id,
    ])->assertSessionHasNoErrors();

    expect($topic->fresh()->vehicle_issue_id)->toBe($this->issue->id)
        ->and($topic->fresh()->engine)->toBe('2.0 TDI 150 CV revisado');
});

test('al marcar la solución se ofrece guardarla como trabajo y cerrar la avería, solo al autor', function () {
    actingAs($this->owner)
        ->post(route('community.store'), [...$this->topicData, 'issue_id' => $this->issue->id])
        ->assertSessionHasNoErrors();
    $topic = ForumTopic::sole();

    actingAs($this->other)
        ->post(route('community.replies.store', $topic), ['body' => 'Cambia las pastillas de freno.'])
        ->assertSessionHasNoErrors();
    $reply = $topic->replies()->sole();

    $this->get(route('community.show', $topic))
        ->assertInertia(fn ($page) => $page->where('issue', null));

    actingAs($this->owner)
        ->put(route('community.solution.update', $topic), ['reply_id' => $reply->id])
        ->assertSessionHasNoErrors();

    $offerUrl = route('maintenance.create', ['vehicle' => $this->vehicle->id, 'issue' => $this->issue->id]);
    $this->get(route('community.show', $topic))
        ->assertInertia(fn ($page) => $page
            ->where('issue.id', $this->issue->id)
            ->where('issue.vehicle_id', $this->vehicle->id)
            ->where('issue.title', 'Ruido al frenar')
            ->where('issue.km', 48000)
            ->where('issue.url', $offerUrl));

    actingAs($this->other)->get(route('community.show', $topic))
        ->assertInertia(fn ($page) => $page->where('issue', null));
    auth()->logout();
    $this->get(route('community.show', $topic))
        ->assertInertia(fn ($page) => $page->where('issue', null));

    actingAs($this->owner);
    $this->get(route('maintenance.create', ['vehicle' => $this->vehicle->id, 'issue' => $this->issue->id]))
        ->assertInertia(fn ($page) => $page
            ->where('initial.type', 'otro')
            ->where('initial.issue_id', $this->issue->id)
            ->where('initial.title', 'Ruido al frenar')
            ->where('initial.km_at_service', 48000)
            ->where('initial.description', 'Cambia las pastillas de freno.')
            ->has('issues', 1));

    $this->post(route('maintenance.store', $this->vehicle), [
        'type' => 'frenos',
        'title' => 'Ruido al frenar',
        'description' => 'Cambia las pastillas de freno.',
        'km_at_service' => 48000,
        'service_date' => '2026-03-02',
        'issue_id' => $this->issue->id,
    ])->assertSessionHasNoErrors();

    $entry = MaintenanceEntry::sole();
    expect($this->issue->fresh()->isOpen())->toBeFalse()
        ->and($this->issue->fresh()->maintenance_entry_id)->toBe($entry->id);

    $this->get(route('community.show', $topic))
        ->assertInertia(fn ($page) => $page->where('issue', null));
});

test('el trabajo no se rellena con averías cerradas ni con averías de otro coche', function () {
    actingAs($this->owner);

    $this->get(route('maintenance.create', ['vehicle' => $this->vehicle->id, 'issue' => $this->issue->id]))
        ->assertInertia(fn ($page) => $page->where('initial.issue_id', $this->issue->id));

    $otherVehicle = Vehicle::factory()->for(Garage::factory()->for($this->owner))->create();
    $foreignIssue = $otherVehicle->issues()->create([
        'title' => 'Otra cosa', 'reported_date' => '2026-03-01', 'km' => 1000,
    ]);
    $this->get(route('maintenance.create', ['vehicle' => $this->vehicle->id, 'issue' => $foreignIssue->id]))
        ->assertInertia(fn ($page) => $page->where('initial', null));

    $this->issue->close();
    $this->get(route('maintenance.create', ['vehicle' => $this->vehicle->id, 'issue' => $this->issue->id]))
        ->assertInertia(fn ($page) => $page->where('initial', null));

    actingAs($this->other)
        ->get(route('maintenance.create', ['vehicle' => $this->vehicle->id, 'issue' => $this->issue->id]))
        ->assertForbidden();
});
