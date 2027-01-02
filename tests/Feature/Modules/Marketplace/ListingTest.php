<?php

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Identity\Models\Garage;
use App\Modules\Marketplace\Models\MarketplaceListing;
use App\Modules\Messaging\Models\Conversation;
use App\Modules\Vehicle\Models\Vehicle;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    config()->set('subscription.features', ['marketplace.create' => ['plans' => ['free']]]);

    $this->seller = User::factory()->create(['email' => 'vendedor@ejemplo.es']);
    $this->buyer = User::factory()->create();
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->seller))->create([
        'plate' => '4321ZZZ', 'vin' => 'WVWZZZ1KZAW000001', 'purchase_price' => 7654, 'current_km' => 90000, 'brand' => 'Seat', 'share_history' => false,
    ]);
    $this->data = [
        'vehicle_id' => $this->vehicle->id, 'title' => 'Seat León', 'description' => 'Muy cuidado', 'price' => 9500,
        'is_negotiable' => true, 'location_city' => 'Huelva', 'location_region' => 'Huelva',
    ];
});

test('publica su coche y nadie ve sus datos privados', function () {
    actingAs($this->seller)->post(route('marketplace.store-listing'), $this->data)->assertSessionHasNoErrors();
    $listing = MarketplaceListing::sole();

    actingAs($this->buyer);

    foreach ([route('marketplace.index', ['search' => 'seat']), route('marketplace.show-listing', $listing)] as $url) {
        $this->get($url)->assertOk()->assertSee('Seat Le')
            ->assertDontSee('vendedor@ejemplo.es')->assertDontSee('4321ZZZ')->assertDontSee('WVWZZZ1KZAW000001')
            ->assertDontSee('7654')->assertDontSee($this->vehicle->qr_token);
    }

    $this->get(route('marketplace.index', ['max_price' => 9000]))->assertInertia(fn ($page) => $page->has('listings.data', 0));
});

test('no se puede anunciar el coche de otro ni dos veces el mismo', function () {
    actingAs($this->buyer)->post(route('marketplace.store-listing'), $this->data)
        ->assertSessionHasErrors(['vehicle_id' => 'Ese coche no es tuyo.']);

    actingAs($this->seller)->post(route('marketplace.store-listing'), $this->data);
    $this->post(route('marketplace.store-listing'), $this->data)->assertSessionHasErrors('vehicle_id');

    expect(MarketplaceListing::count())->toBe(1);
});

test('solo el dueño edita, y un anuncio retirado deja de verse', function () {
    actingAs($this->seller)->post(route('marketplace.store-listing'), $this->data);
    $listing = MarketplaceListing::sole();
    $changes = [...$this->data, 'price' => 9000, 'status' => 'sold'];

    actingAs($this->buyer)->patch(route('marketplace.update', $listing), $changes)->assertForbidden();
    $this->delete(route('marketplace.destroy', $listing))->assertForbidden();

    actingAs($this->seller)->patch(route('marketplace.update', $listing), $changes)->assertSessionHasNoErrors();
    actingAs($this->buyer)->get(route('marketplace.show-listing', $listing))->assertNotFound();
});

test('comprador y vendedor hablan, y un tercero no lee la conversación', function () {
    actingAs($this->seller)->post(route('marketplace.store-listing'), $this->data);

    actingAs($this->buyer)->post(route('messaging.store'), ['listing_id' => MarketplaceListing::sole()->id, 'message' => '¿Sigue a la venta?']);
    $conversation = Conversation::sole();

    expect(Notification::where('user_id', $this->seller->id)->where('type', 'mensaje')->count())->toBe(1);

    actingAs($this->seller)->get(route('messaging.index'))
        ->assertInertia(fn ($page) => $page->where('conversations.0.unread', 1)->where('conversations.0.with', $this->buyer->shortName()));
    $this->post(route('messaging.reply', $conversation), ['message' => 'Sí']);

    actingAs($this->buyer)->get(route('messaging.show', $conversation))
        ->assertInertia(fn ($page) => $page->has('messages', 2)->where('messages.1.mine', false))
        ->assertDontSee('vendedor@ejemplo.es');

    actingAs(User::factory()->create())->get(route('messaging.show', $conversation))->assertForbidden();
});

test('anuncio, conversación y aviso de mensaje enseñan solo el nombre corto', function () {
    $seller = User::factory()->create(['name' => 'Vendedor Apellido']);
    $buyer = User::factory()->create(['name' => 'Comprador Apellido']);
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($seller))->create(['brand' => 'Seat', 'model' => 'León']);

    actingAs($seller)->post(route('marketplace.store-listing'), [...$this->data, 'vehicle_id' => $vehicle->id])->assertSessionHasNoErrors();
    $listing = MarketplaceListing::sole();

    actingAs($buyer)->get(route('marketplace.show-listing', $listing))
        ->assertInertia(fn ($page) => $page->where('listing.seller', 'Vendedor'))
        ->assertDontSee('Vendedor Apellido');

    actingAs($buyer)->post(route('messaging.store'), ['listing_id' => $listing->id, 'message' => '¿Sigue a la venta?']);
    $conversation = Conversation::sole();

    $notification = Notification::where('user_id', $seller->id)->where('type', 'mensaje')->sole();
    expect($notification->title)->toBe('Mensaje de Comprador');

    actingAs($seller)->get(route('messaging.index'))
        ->assertInertia(fn ($page) => $page->where('conversations.0.with', 'Comprador'));
    actingAs($seller)->get(route('messaging.show', $conversation))
        ->assertInertia(fn ($page) => $page->where('conversation.with', 'Comprador'))
        ->assertDontSee('Comprador Apellido');
});

test('la búsqueda del mercado encuentra sin distinguir mayúsculas ni tildes y escapa comodines', function () {
    $seat = Vehicle::factory()->for(Garage::factory()->for($this->seller))->create(['brand' => 'Seat', 'model' => 'León']);
    $bmw = Vehicle::factory()->for(Garage::factory()->for($this->seller))->create(['brand' => 'BMW', 'model' => 'Serie 3']);

    actingAs($this->seller)->post(route('marketplace.store-listing'), [...$this->data, 'vehicle_id' => $seat->id])->assertSessionHasNoErrors();
    actingAs($this->seller)->post(route('marketplace.store-listing'), [
        ...$this->data, 'vehicle_id' => $bmw->id, 'title' => 'Deportivo 100% original', 'location_city' => 'Sevilla',
    ])->assertSessionHasNoErrors();

    actingAs($this->buyer)->get(route('marketplace.index', ['search' => 'LEON']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('listings.data', 1)->where('listings.data.0.title', 'Seat León'));

    $this->get(route('marketplace.index', ['search' => '100%']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('listings.data', 1)->where('listings.data.0.title', 'Deportivo 100% original'));

    $this->get(route('marketplace.index', ['search' => 'BMW']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('listings.data', 1)->where('listings.data.0.title', 'Deportivo 100% original'));

    $this->get(route('marketplace.index', ['search' => 'no existe']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('listings.data', 0));
});
