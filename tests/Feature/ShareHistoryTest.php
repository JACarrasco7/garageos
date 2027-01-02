<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

beforeEach(function () {
    Storage::fake('local');
    $this->user = User::factory()->create();
    $this->garage = Garage::factory()->create(['user_id' => $this->user->id]);
    $this->vehicle = Vehicle::factory()->create(['garage_id' => $this->garage->id, 'current_km' => 500]);
});

function addEntryWithInvoice($test)
{
    actingAs($test->user)->post(route('maintenance.store', $test->vehicle), [
        'type' => 'aceite',
        'title' => 'Cambio de aceite',
        'km_at_service' => 1000,
        'service_date' => '2026-01-10',
        'cost' => 90,
        'notes' => 'nota privada',
        'invoice' => UploadedFile::fake()->create('factura.pdf', 100, 'application/pdf'),
    ])->assertSessionHasNoErrors();

    auth()->logout();

    return $test->vehicle->maintenanceEntries()->firstOrFail();
}

test('the public page hides private data and history by default', function () {
    addEntryWithInvoice($this);

    get(route('public.vehicles.show', $this->vehicle->qr_token))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Vehicle/Public')
            ->missing('vehicle.vin')
            ->missing('vehicle.purchase_price')
            ->missing('vehicle.qr_token')
            ->where('historyShared', false)
            ->has('entries', 0));

    getJson(route('api.vehicles.show', $this->vehicle->qr_token))
        ->assertOk()
        ->assertJsonCount(0, 'maintenance')
        ->assertJsonCount(0, 'documents');
});

test('shared history never includes cost or notes', function () {
    addEntryWithInvoice($this);
    $this->vehicle->update(['share_history' => true]);

    get(route('public.vehicles.show', $this->vehicle->qr_token))
        ->assertInertia(fn (Assert $page) => $page
            ->has('entries', 1)
            ->where('entries.0.has_invoice', true)
            ->where('entries.0.invoice_url', null)
            ->missing('entries.0.cost')
            ->missing('entries.0.notes'));
});

test('invoices are only downloadable when the owner allows it', function () {
    $entry = addEntryWithInvoice($this);
    $url = route('public.vehicles.invoice', [$this->vehicle->qr_token, $entry->id]);

    get($url)->assertNotFound();

    $this->vehicle->update(['share_history' => true, 'share_invoices' => true]);
    get($url)->assertOk();

    $other = Vehicle::factory()->create([
        'garage_id' => $this->garage->id,
        'share_history' => true,
        'share_invoices' => true,
    ]);
    get(route('public.vehicles.invoice', [$other->qr_token, $entry->id]))->assertNotFound();
});

test('only the owner can open the invoice or change sharing', function () {
    $entry = addEntryWithInvoice($this);
    $stranger = User::factory()->create();

    actingAs($stranger)->get(route('maintenance.invoice', $entry))->assertForbidden();
    actingAs($stranger)->put(route('vehicles.share.update', $this->vehicle), [
        'share_history' => true,
        'share_invoices' => true,
    ])->assertForbidden();

    actingAs($this->user)->get(route('maintenance.invoice', $entry))->assertOk();
});

test('regenerating the link revokes the old one', function () {
    $old = $this->vehicle->qr_token;

    actingAs($this->user)->post(route('vehicles.share.regenerate', $this->vehicle))->assertRedirect();

    get(route('public.vehicles.show', $old))->assertNotFound();
});
