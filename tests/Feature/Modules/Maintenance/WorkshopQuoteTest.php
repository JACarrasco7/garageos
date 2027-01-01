<?php

use App\Mail\QuoteStatusMail;
use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopQuote;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Support\Facades\Mail;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Mail::fake();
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

test('el cliente puede anular su petición mientras nadie responda y el taller se entera sin duplicados', function () {
    actingAs($this->client)->post(route('quotes.store'), $this->quoteData);
    $quote = WorkshopQuote::sole();

    actingAs($this->client)->put(route('quotes.cancel', $quote))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', 'Presupuesto anulado.');

    expect($quote->fresh()->status)->toBe(WorkshopQuote::STATUS_CANCELLED);
    $notice = Notification::where('user_id', $this->owner->id)->latest('id')->first();
    expect($notice->title)->toBe('Un cliente ha anulado su petición de presupuesto')
        ->and($notice->data['url'])->toBe(route('workshops.mine', [], false));
    expect(Mail::sent(QuoteStatusMail::class)->filter(fn (QuoteStatusMail $mail) => $mail->hasTo($this->owner->email)
        && $mail->headline === 'Un cliente ha anulado su petición de presupuesto')->count())->toBe(1);

    actingAs($this->client)->put(route('quotes.cancel', $quote))->assertSessionHasErrors('quote');
    expect(Notification::where('user_id', $this->owner->id)->where('title', 'Un cliente ha anulado su petición de presupuesto')->count())->toBe(1)
        ->and(Mail::sent(QuoteStatusMail::class)->count())->toBe(1);

    actingAs($this->client)->post(route('quotes.store'), $this->quoteData);
    $answered = WorkshopQuote::latest('id')->first();
    actingAs($this->owner)->put(route('quotes.respond', $answered), ['amount' => 90])->assertSessionHasNoErrors();

    actingAs($this->client)->put(route('quotes.cancel', $answered))->assertSessionHasErrors('quote');
    expect($answered->fresh()->status)->toBe(WorkshopQuote::STATUS_ANSWERED);
});

test('el taller puede decir que no puede hacer el trabajo con motivo opcional y el cliente se entera', function () {
    actingAs($this->client)->post(route('quotes.store'), $this->quoteData);
    $quote = WorkshopQuote::sole();

    actingAs($this->owner)->put(route('quotes.decline', $quote), ['decline_reason' => 'No tenemos máquina para ese modelo.'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', 'Le has dicho al cliente que no puedes hacer ese trabajo.');

    $quote->refresh();
    expect($quote->status)->toBe(WorkshopQuote::STATUS_DECLINED)
        ->and($quote->decline_reason)->toBe('No tenemos máquina para ese modelo.')
        ->and($quote->responded_at)->not->toBeNull();

    $notice = Notification::where('user_id', $this->client->id)->sole();
    expect($notice->title)->toBe('Talleres Pepe no puede hacer ese trabajo')
        ->and($notice->body)->toBe('No tenemos máquina para ese modelo.')
        ->and($notice->data['url'])->toBe(route('quotes.index', [], false));

    $mail = Mail::sent(QuoteStatusMail::class)->first();
    expect($mail)->not->toBeNull()
        ->and($mail->hasTo($this->client->email))->toBeTrue()
        ->and($mail->headline)->toBe('Talleres Pepe no puede hacer ese trabajo');

    $html = (new QuoteStatusMail($this->client->fresh(), $quote->load('workshop'), $mail->headline, $mail->summary, route('quotes.index')))->render();
    expect($html)->toContain('No tenemos máquina para ese modelo.')
        ->toContain('/correo/baja/'.$this->client->id.'/presupuesto');

    actingAs($this->owner)->put(route('quotes.respond', $quote), ['amount' => 50])->assertSessionHasErrors('quote');
    actingAs($this->owner)->put(route('quotes.decline', $quote), [])->assertSessionHasErrors('quote');
    expect(Notification::where('user_id', $this->client->id)->count())->toBe(1)
        ->and(Mail::sent(QuoteStatusMail::class)->count())->toBe(1);

    actingAs($this->client)->post(route('quotes.store'), $this->quoteData);
    $second = WorkshopQuote::latest('id')->first();
    actingAs($this->owner)->put(route('quotes.decline', $second), [])->assertSessionHasNoErrors();
    expect($second->fresh()->status)->toBe(WorkshopQuote::STATUS_DECLINED)
        ->and($second->fresh()->decline_reason)->toBeNull();
});

test('el taller responde con validez y el cliente acepta o rechaza avisando al taller sin duplicados', function () {
    actingAs($this->client)->post(route('quotes.store'), $this->quoteData);
    $quote = WorkshopQuote::sole();

    actingAs($this->owner)->put(route('quotes.respond', $quote), [
        'amount' => 300,
        'response_note' => 'Lo hacemos el jueves.',
        'valid_until' => now()->addDays(7)->toDateString(),
    ])->assertSessionHasNoErrors();

    $quote->refresh();
    expect($quote->status)->toBe(WorkshopQuote::STATUS_ANSWERED)
        ->and($quote->valid_until->toDateString())->toBe(now()->addDays(7)->toDateString())
        ->and($quote->isExpired())->toBeFalse();
    expect(Notification::where('user_id', $this->client->id)->sole()->body)
        ->toContain('Válido hasta el '.now()->addDays(7)->format('d/m/Y'));

    actingAs($this->client)->put(route('quotes.accept', $quote))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', 'Presupuesto aceptado. Ya puedes apuntarlo en el historial de tu coche.');

    expect($quote->fresh()->status)->toBe(WorkshopQuote::STATUS_ACCEPTED);
    $title = $this->client->name.' ha aceptado tu presupuesto';
    expect(Notification::where('user_id', $this->owner->id)->latest('id')->first()->title)->toBe($title)
        ->and(Notification::where('user_id', $this->owner->id)->where('title', $title)->count())->toBe(1);

    actingAs($this->client)->put(route('quotes.accept', $quote))->assertSessionHasErrors('quote');
    actingAs($this->client)->put(route('quotes.reject', $quote))->assertSessionHasErrors('quote');
    expect(Notification::where('user_id', $this->owner->id)->where('title', $title)->count())->toBe(1)
        ->and(Mail::sent(QuoteStatusMail::class)->filter(fn (QuoteStatusMail $mail) => $mail->headline === $title && $mail->hasTo($this->owner->email))->count())->toBe(1);

    actingAs($this->client)->post(route('quotes.store'), $this->quoteData);
    $other = WorkshopQuote::latest('id')->first();
    actingAs($this->owner)->put(route('quotes.respond', $other), ['amount' => 120])->assertSessionHasNoErrors();
    actingAs($this->client)->put(route('quotes.reject', $other))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', 'Presupuesto rechazado.');

    $rejectedTitle = $this->client->name.' ha rechazado tu presupuesto';
    expect($other->fresh()->status)->toBe(WorkshopQuote::STATUS_REJECTED)
        ->and(Notification::where('user_id', $this->owner->id)->where('title', $rejectedTitle)->count())->toBe(1)
        ->and(Mail::sent(QuoteStatusMail::class)->filter(fn (QuoteStatusMail $mail) => $mail->headline === $rejectedTitle && $mail->quote->is($other))->count())->toBe(1);
});

test('un presupuesto caducado no se puede aceptar y se ve como caducado en las dos pantallas', function () {
    actingAs($this->client)->post(route('quotes.store'), $this->quoteData);
    $quote = WorkshopQuote::sole();
    $validUntil = now()->toDateString();
    actingAs($this->owner)->put(route('quotes.respond', $quote), [
        'amount' => 150,
        'valid_until' => $validUntil,
    ])->assertSessionHasNoErrors();

    actingAs($this->client)->post(route('quotes.store'), $this->quoteData);
    $other = WorkshopQuote::latest('id')->first();
    actingAs($this->owner)->put(route('quotes.respond', $other), [
        'amount' => 100,
        'valid_until' => now()->subDay()->toDateString(),
    ])->assertSessionHasErrors('valid_until');
    $other->delete();

    $this->travel(1)->days();

    actingAs($this->client)->put(route('quotes.accept', $quote))->assertSessionHasErrors('quote');
    expect($quote->fresh()->status)->toBe(WorkshopQuote::STATUS_ANSWERED)
        ->and($quote->fresh()->isExpired())->toBeTrue();

    actingAs($this->client)->get(route('quotes.index'))
        ->assertInertia(fn ($page) => $page
            ->where('quotes.data.0.status', 'answered')
            ->where('quotes.data.0.is_expired', true)
            ->where('quotes.data.0.valid_until', $validUntil));

    actingAs($this->owner)->get(route('workshops.mine'))
        ->assertInertia(fn ($page) => $page
            ->where('quotes.data.0.is_expired', true));

    expect(file_get_contents(resource_path('js/lib/quotes.ts')))->toContain('Caducado')
        ->and(file_get_contents(resource_path('js/Pages/Quote/Index.vue')))->toContain('no se puede aceptar')
        ->and(file_get_contents(resource_path('js/Pages/Workshop/Mine.vue')))->toContain('workshopQuoteStatusLabel');
});

test('apuntar un presupuesto aceptado en el historial lo enlaza y al borrar el trabajo vuelve a aceptado', function () {
    actingAs($this->client)->post(route('quotes.store'), $this->quoteData);
    $quote = WorkshopQuote::sole();
    actingAs($this->owner)->put(route('quotes.respond', $quote), [
        'amount' => 250.5,
        'response_note' => 'Pastillas y discos.',
    ])->assertSessionHasNoErrors();
    actingAs($this->client)->put(route('quotes.accept', $quote))->assertSessionHasNoErrors();

    actingAs($this->client)->get(route('maintenance.create', ['vehicle' => $this->vehicle, 'quote' => $quote->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Maintenance/Create')
            ->where('initial.type', 'frenos')
            ->where('initial.title', 'Frenos')
            ->where('initial.cost', '250.50')
            ->where('initial.quote_id', $quote->id)
            ->where('initial.issue_id', null)
            ->where('workshop.id', $this->workshop->id)
            ->where('workshop.name', 'Talleres Pepe'));

    actingAs($this->client)->get(route('quotes.index'))
        ->assertInertia(fn ($page) => $page
            ->where('quotes.data.0.status', 'accepted')
            ->where('quotes.data.0.can_log', true)
            ->where('quotes.data.0.vehicle_id', $this->vehicle->id));

    actingAs($this->client)->post(route('maintenance.store', $this->vehicle), [
        'type' => 'frenos',
        'title' => 'Discos y pastillas de freno',
        'km_at_service' => 86000,
        'service_date' => '2026-12-20',
        'cost' => 250.5,
        'workshop_id' => $this->workshop->id,
        'quote_id' => $quote->id,
    ])->assertSessionHasNoErrors();

    $entry = MaintenanceEntry::sole();
    expect($entry->type)->toBe('frenos')
        ->and($entry->title)->toBe('Discos y pastillas de freno')
        ->and((float) $entry->cost)->toBe(250.5)
        ->and($entry->km_at_service)->toBe(86000)
        ->and($entry->service_date->toDateString())->toBe('2026-12-20')
        ->and($entry->workshop_id)->toBe($this->workshop->id);

    $quote->refresh();
    expect($quote->status)->toBe(WorkshopQuote::STATUS_DONE)
        ->and($quote->maintenance_entry_id)->toBe($entry->id);

    actingAs($this->client)->get(route('quotes.index'))
        ->assertInertia(fn ($page) => $page
            ->where('quotes.data.0.status', 'done')
            ->where('quotes.data.0.maintenance_entry_id', $entry->id));

    actingAs($this->client)->delete(route('maintenance.destroy', $entry))->assertSessionHasNoErrors();
    expect(MaintenanceEntry::count())->toBe(0);
    $quote->refresh();
    expect($quote->status)->toBe(WorkshopQuote::STATUS_ACCEPTED)
        ->and($quote->maintenance_entry_id)->toBeNull();
});

test('no se ofrece apuntar un presupuesto si el coche ya no es suyo o se borró, ni se enlaza desde otro coche', function () {
    actingAs($this->client)->post(route('quotes.store'), $this->quoteData);
    $quote = WorkshopQuote::sole();

    actingAs($this->client)->get(route('maintenance.create', ['vehicle' => $this->vehicle, 'quote' => $quote->id]))
        ->assertInertia(fn ($page) => $page
            ->where('initial', null)
            ->where('workshop', null));

    actingAs($this->owner)->put(route('quotes.respond', $quote), ['amount' => 100])->assertSessionHasNoErrors();
    actingAs($this->client)->put(route('quotes.accept', $quote))->assertSessionHasNoErrors();

    actingAs($this->client)->get(route('quotes.index'))
        ->assertInertia(fn ($page) => $page->where('quotes.data.0.can_log', true));

    $garageId = $this->vehicle->garage_id;
    $other = User::factory()->create();
    $this->vehicle->update(['garage_id' => Garage::factory()->for($other)->create()->id]);

    actingAs($this->client)->get(route('quotes.index'))
        ->assertInertia(fn ($page) => $page->where('quotes.data.0.can_log', false));
    actingAs($this->client)->get(route('maintenance.create', ['vehicle' => $this->vehicle, 'quote' => $quote->id]))
        ->assertForbidden();
    actingAs($this->client)->post(route('maintenance.store', $this->vehicle), [
        'type' => 'frenos', 'title' => 'Discos', 'km_at_service' => 86000, 'service_date' => '2026-12-20',
        'quote_id' => $quote->id,
    ])->assertForbidden();

    $this->vehicle->update(['garage_id' => $garageId]);
    $ownVehicle = Vehicle::factory()->for(Garage::factory()->for($this->client))->create();
    actingAs($this->client)->post(route('maintenance.store', $ownVehicle), [
        'type' => 'frenos', 'title' => 'Discos', 'km_at_service' => 86000, 'service_date' => '2026-12-20',
        'quote_id' => $quote->id,
    ])->assertSessionHasErrors('quote_id');
    expect(MaintenanceEntry::count())->toBe(0)
        ->and($quote->fresh()->status)->toBe(WorkshopQuote::STATUS_ACCEPTED);

    $this->vehicle->delete();
    actingAs($this->client)->get(route('quotes.index'))
        ->assertInertia(fn ($page) => $page->where('quotes.data.0.can_log', false));
    actingAs($this->client)->get(route('maintenance.create', ['vehicle' => $this->vehicle, 'quote' => $quote->id]))
        ->assertNotFound();
});

test('nadie cambia un presupuesto ajeno y solo el taller dueño responde o declina', function () {
    actingAs($this->client)->post(route('quotes.store'), $this->quoteData);
    $quote = WorkshopQuote::sole();
    $stranger = User::factory()->create();
    $otherOwner = User::factory()->create();
    Workshop::create(['user_id' => $otherOwner->id, 'name' => 'Otro taller', 'is_verified' => true]);

    actingAs($this->owner)->put(route('quotes.cancel', $quote))->assertForbidden();
    actingAs($this->owner)->put(route('quotes.accept', $quote))->assertForbidden();
    actingAs($this->owner)->put(route('quotes.reject', $quote))->assertForbidden();
    actingAs($this->client)->put(route('quotes.respond', $quote), ['amount' => 10])->assertForbidden();
    actingAs($this->client)->put(route('quotes.decline', $quote), [])->assertForbidden();
    actingAs($stranger)->put(route('quotes.cancel', $quote))->assertForbidden();
    actingAs($stranger)->put(route('quotes.accept', $quote))->assertForbidden();
    actingAs($stranger)->put(route('quotes.reject', $quote))->assertForbidden();
    actingAs($stranger)->put(route('quotes.decline', $quote), [])->assertForbidden();
    actingAs($otherOwner)->put(route('quotes.respond', $quote), ['amount' => 10])->assertForbidden();
    actingAs($otherOwner)->put(route('quotes.decline', $quote), [])->assertForbidden();

    expect($quote->fresh()->status)->toBe(WorkshopQuote::STATUS_PENDING)
        ->and(Notification::where('user_id', $this->client->id)->count())->toBe(0)
        ->and(Mail::sent(QuoteStatusMail::class)->count())->toBe(0);

    auth()->logout();
    $this->put(route('quotes.cancel', $quote))->assertRedirect(route('login'));
    $this->put(route('quotes.accept', $quote))->assertRedirect(route('login'));
    $this->put(route('quotes.decline', $quote))->assertRedirect(route('login'));
});

test('cada aviso respeta las preferencias de correo y aun así llega a la app', function () {
    $this->owner->setEmailPreference('presupuesto', false);
    actingAs($this->client)->post(route('quotes.store'), $this->quoteData);
    $quote = WorkshopQuote::sole();

    actingAs($this->client)->put(route('quotes.cancel', $quote))->assertSessionHasNoErrors();
    expect(Notification::where('user_id', $this->owner->id)->where('title', 'Un cliente ha anulado su petición de presupuesto')->count())->toBe(1)
        ->and(Mail::sent(QuoteStatusMail::class)->count())->toBe(0);

    $this->client->setEmailPreference('presupuesto', false);
    actingAs($this->client)->post(route('quotes.store'), $this->quoteData);
    $second = WorkshopQuote::latest('id')->first();
    actingAs($this->owner)->put(route('quotes.decline', $second), [])->assertSessionHasNoErrors();

    expect(Notification::where('user_id', $this->client->id)->where('title', 'Talleres Pepe no puede hacer ese trabajo')->count())->toBe(1)
        ->and(Mail::sent(QuoteStatusMail::class)->count())->toBe(0);
});
