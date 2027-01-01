<?php

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopQuote;
use App\Modules\Vehicle\Models\Vehicle;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->client = User::factory()->create();
    $this->workshop = Workshop::create([
        'user_id' => $this->owner->id,
        'name' => 'Talleres Pepe',
        'city' => 'Huelva',
        'is_verified' => true,
    ]);
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->client))->create([
        'brand' => 'Seat',
        'model' => 'Ibiza',
        'year' => 2018,
        'fuel_type' => 'diesel',
        'plate' => '1234ABC',
        'vin' => 'VSSZZZ6JZJR000001',
        'current_km' => 85000,
    ]);
    $this->vehicle->specs()->create(['engine_cc' => 1598, 'power_hp' => 115]);
    $this->quoteData = [
        'workshop_id' => $this->workshop->id,
        'vehicle_id' => $this->vehicle->id,
        'work_type' => 'frenos',
        'message' => 'Hace ruido al frenar y quiero que lo miren.',
    ];
});

test('pedir presupuesto guarda solo los datos permitidos y el taller lo ve en su panel', function () {
    actingAs($this->client)->post(route('quotes.store'), $this->quoteData)
        ->assertRedirect(route('quotes.index'))->assertSessionHasNoErrors();

    $quote = WorkshopQuote::sole();
    expect($quote->status)->toBe(WorkshopQuote::STATUS_PENDING)
        ->and($quote->vehicle_brand)->toBe('Seat')
        ->and($quote->vehicle_model)->toBe('Ibiza')
        ->and($quote->vehicle_year)->toBe(2018)
        ->and($quote->vehicle_fuel_type)->toBe('diesel')
        ->and($quote->vehicle_engine_cc)->toBe(1598)
        ->and($quote->vehicle_power_hp)->toBe(115)
        ->and($quote->vehicle_km)->toBe(85000)
        ->and($quote->plate)->toBeNull()
        ->and($quote->vin)->toBeNull()
        ->and(Notification::where('user_id', $this->client->id)->count())->toBe(0);

    $aviso = Notification::where('user_id', $this->owner->id)->sole();
    expect($aviso->title)->toBe('Un cliente te pide presupuesto')
        ->and($aviso->data['url'])->toBe(route('workshops.mine', [], false));

    actingAs($this->owner)->get(route('workshops.mine'))
        ->assertInertia(fn ($page) => $page
            ->has('quotes.data', 1)
            ->where('quotes.data.0.client', $this->client->name)
            ->where('quotes.data.0.work_type', 'frenos')
            ->where('quotes.data.0.vehicle.brand', 'Seat')
            ->where('quotes.data.0.vehicle.plate', null)
            ->where('quotes.data.0.vehicle.vin', null))
        ->assertDontSee('1234ABC')
        ->assertDontSee('VSSZZZ6JZJR000001');
});

test('la matrícula y el bastidor solo se comparten si el usuario marca las casillas', function () {
    actingAs($this->client)->post(route('quotes.store'), [
        ...$this->quoteData,
        'share_plate' => true,
        'share_vin' => true,
    ])->assertSessionHasNoErrors();

    $quote = WorkshopQuote::sole();
    expect($quote->plate)->toBe('1234ABC')->and($quote->vin)->toBe('VSSZZZ6JZJR000001');

    $this->vehicle->update(['plate' => '9999ZZZ', 'vin' => 'VSSZZZ6JZJR999999']);

    actingAs($this->owner)->get(route('workshops.mine'))
        ->assertInertia(fn ($page) => $page
            ->where('quotes.data.0.vehicle.plate', '1234ABC')
            ->where('quotes.data.0.vehicle.vin', 'VSSZZZ6JZJR000001'));
});

test('el taller responde importe y nota, el cliente recibe el aviso y lo ve en sus presupuestos', function () {
    actingAs($this->client)->post(route('quotes.store'), $this->quoteData);
    $quote = WorkshopQuote::sole();

    actingAs($this->owner)->put(route('quotes.respond', $quote), [
        'amount' => 250.5,
        'response_note' => 'Cambio de pastillas y discos delanteros.',
    ])->assertSessionHasNoErrors();

    $quote->refresh();
    expect($quote->status)->toBe(WorkshopQuote::STATUS_ANSWERED)
        ->and((float) $quote->amount)->toBe(250.5)
        ->and($quote->response_note)->toBe('Cambio de pastillas y discos delanteros.')
        ->and($quote->responded_at)->not->toBeNull();

    $notification = Notification::where('user_id', $this->client->id)->sole();
    expect($notification->type)->toBe('taller')
        ->and($notification->title)->toBe('Talleres Pepe ha respondido a tu presupuesto')
        ->and($notification->body)->toBe('250,50 € · Cambio de pastillas y discos delanteros.')
        ->and($notification->data['url'])->toBe(route('quotes.index', [], false));

    actingAs($this->client)->get(route('quotes.index'))
        ->assertInertia(fn ($page) => $page
            ->has('quotes.data', 1)
            ->where('quotes.data.0.status', 'answered')
            ->where('quotes.data.0.amount', 250.5)
            ->where('quotes.data.0.response_note', 'Cambio de pastillas y discos delanteros.')
            ->where('quotes.data.0.workshop.name', 'Talleres Pepe'));
});

test('solo el taller dueño responde y solo una vez', function () {
    actingAs($this->client)->post(route('quotes.store'), $this->quoteData);
    $quote = WorkshopQuote::sole();
    $rival = User::factory()->create();
    Workshop::create(['user_id' => $rival->id, 'name' => 'Otro', 'is_verified' => true]);

    actingAs($this->client)->put(route('quotes.respond', $quote), ['amount' => 100])->assertForbidden();
    actingAs($rival)->put(route('quotes.respond', $quote), ['amount' => 100])->assertForbidden();

    actingAs($this->owner)->put(route('quotes.respond', $quote), ['amount' => 100])->assertSessionHasNoErrors();
    $this->put(route('quotes.respond', $quote), ['amount' => 90])->assertSessionHasErrors('quote');

    expect((float) $quote->fresh()->amount)->toBe(100.0)
        ->and(Notification::where('user_id', $this->client->id)->count())->toBe(1);
});

test('no se piden presupuestos a talleres sin dueño ni sin publicar, ni con coches ajenos o datos inválidos', function () {
    $unowned = Workshop::create(['user_id' => null, 'name' => 'Sin dueño', 'is_verified' => true]);
    $hidden = Workshop::create(['user_id' => User::factory()->create()->id, 'name' => 'Sin publicar', 'is_verified' => false]);
    $other = User::factory()->create();
    $otherVehicle = Vehicle::factory()->for(Garage::factory()->for($other))->create();

    actingAs($this->client)->post(route('quotes.store'), [...$this->quoteData, 'workshop_id' => $unowned->id])
        ->assertSessionHasErrors('workshop_id');
    $this->post(route('quotes.store'), [...$this->quoteData, 'workshop_id' => $hidden->id])
        ->assertSessionHasErrors('workshop_id');
    $this->post(route('quotes.store'), [...$this->quoteData, 'workshop_id' => 999999])
        ->assertSessionHasErrors('workshop_id');
    $this->post(route('quotes.store'), [...$this->quoteData, 'vehicle_id' => $otherVehicle->id])
        ->assertSessionHasErrors('vehicle_id');
    $this->post(route('quotes.store'), [...$this->quoteData, 'work_type' => 'inventado', 'message' => 'corto'])
        ->assertSessionHasErrors(['work_type', 'message']);
    $this->post(route('quotes.store'), [...$this->quoteData, 'share_plate' => 'sí', 'share_vin' => 'sí'])
        ->assertSessionHasErrors(['share_plate', 'share_vin']);

    expect(WorkshopQuote::count())->toBe(0);
});

test('no se pide presupuesto a tu propio taller y hace falta entrar', function () {
    $ownerVehicle = Vehicle::factory()->for(Garage::factory()->for($this->owner))->create();

    actingAs($this->owner)->post(route('quotes.store'), [...$this->quoteData, 'vehicle_id' => $ownerVehicle->id])->assertForbidden();

    auth()->logout();
    $this->post(route('quotes.store'), $this->quoteData)->assertRedirect(route('login'));
    $this->get(route('quotes.create'))->assertRedirect(route('login'));
    $this->get(route('quotes.index'))->assertRedirect(route('login'));

    expect(WorkshopQuote::count())->toBe(0);
});

test('cada uno ve solo sus presupuestos y el formulario preselecciona coche y taller', function () {
    actingAs($this->client)->get(route('quotes.create', ['vehicle' => $this->vehicle->id, 'workshop' => $this->workshop->id]))
        ->assertInertia(fn ($page) => $page
            ->has('vehicles', 1)
            ->where('vehicles.0.id', $this->vehicle->id)
            ->has('workshops', 1)
            ->where('workshops.0.id', $this->workshop->id)
            ->where('defaults.vehicle_id', $this->vehicle->id)
            ->where('defaults.workshop_id', $this->workshop->id));

    actingAs($this->client)->post(route('quotes.store'), $this->quoteData);

    $other = User::factory()->create();
    actingAs($other)->get(route('quotes.create', ['vehicle' => $this->vehicle->id, 'workshop' => $this->workshop->id]))
        ->assertInertia(fn ($page) => $page
            ->has('vehicles', 0)
            ->where('defaults.vehicle_id', null)
            ->where('defaults.workshop_id', $this->workshop->id));
    actingAs($other)->get(route('quotes.index'))->assertInertia(fn ($page) => $page->has('quotes.data', 0));
});

test('flujo completo: el cliente pide presupuesto, el taller contesta y el cliente lo ve', function () {
    actingAs($this->client)->get(route('quotes.create', ['workshop' => $this->workshop->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Quote/Create')
            ->where('defaults.workshop_id', $this->workshop->id)
            ->has('workshops', 1));

    actingAs($this->client)->post(route('quotes.store'), $this->quoteData)
        ->assertRedirect(route('quotes.index'))
        ->assertSessionHas('success', 'Presupuesto pedido. Te avisamos cuando el taller responda.');

    actingAs($this->client)->get(route('quotes.index'))
        ->assertInertia(fn ($page) => $page->component('Quote/Index')
            ->where('quotes.data.0.status', 'pending')
            ->where('quotes.data.0.amount', null));
    $quote = WorkshopQuote::sole();

    actingAs($this->owner)->get(route('workshops.mine'))
        ->assertInertia(fn ($page) => $page->component('Workshop/Mine')
            ->where('quotes.data.0.status', 'pending')
            ->where('quotes.data.0.client', $this->client->name));

    actingAs($this->owner)->put(route('quotes.respond', $quote), [
        'amount' => 199.99,
        'response_note' => 'Te lo dejamos el martes.',
    ])->assertSessionHasNoErrors()
        ->assertSessionHas('success', 'Presupuesto enviado.');

    actingAs($this->client)->get(route('quotes.index'))
        ->assertInertia(fn ($page) => $page
            ->where('quotes.data.0.status', 'answered')
            ->where('quotes.data.0.amount', 199.99)
            ->where('quotes.data.0.response_note', 'Te lo dejamos el martes.')
            ->where('quotes.data.0.workshop.name', 'Talleres Pepe'));
    expect(Notification::where('user_id', $this->client->id)->sole()->type)->toBe('taller');

    $other = User::factory()->create();
    actingAs($other)->get(route('quotes.index'))
        ->assertInertia(fn ($page) => $page->has('quotes.data', 0));
    actingAs($other)->put(route('quotes.respond', $quote), ['amount' => 10])->assertForbidden();
});

test('el taller sin presupuestos ve un estado vacío claro', function () {
    actingAs($this->owner)->get(route('workshops.mine'))
        ->assertInertia(fn ($page) => $page->component('Workshop/Mine')
            ->has('quotes.data', 0));

    $mine = file_get_contents(resource_path('js/Pages/Workshop/Mine.vue'));
    expect($mine)->toContain('Todavía no te ha pedido presupuesto nadie.');
});

test('la respuesta exige un importe positivo y una nota razonable', function () {
    actingAs($this->client)->post(route('quotes.store'), $this->quoteData);
    $quote = WorkshopQuote::sole();

    actingAs($this->owner)->put(route('quotes.respond', $quote), ['amount' => 0])->assertSessionHasErrors('amount');
    $this->put(route('quotes.respond', $quote), [])->assertSessionHasErrors('amount');
    $this->put(route('quotes.respond', $quote), ['amount' => 50, 'response_note' => str_repeat('a', 1001)])
        ->assertSessionHasErrors('response_note');

    expect($quote->fresh()->status)->toBe(WorkshopQuote::STATUS_PENDING)
        ->and(Notification::where('user_id', $this->client->id)->count())->toBe(0);
});

test('pedir presupuesto explica que solo salen talleres que lo reciben y enlaza al directorio también si está vacío', function () {
    $create = file_get_contents(resource_path('js/Pages/Quote/Create.vue'));

    expect($create)
        ->toContain('Solo aparecen los talleres que aceptan presupuestos en línea')
        ->toContain('Todavía no hay talleres disponibles para pedir presupuesto.')
        ->and(substr_count($create, "route('workshops.public')"))->toBeGreaterThanOrEqual(2);
});
