<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create();
});

test('el enlace con nombre enseña los errores de nombre y caducidad en español', function () {
    actingAs($this->user)
        ->post(route('vehicles.share-links.store', $this->vehicle), [
            'name' => '',
            'expires_at' => '2020-01-01',
        ])
        ->assertSessionHasErrors([
            'name' => 'Falta el nombre.',
            'expires_at' => 'La fecha de caducidad no puede ser anterior a hoy.',
        ]);

    expect($this->vehicle->shareLinks()->count())->toBe(0);
});

test('el enlace principal avisa en español si la caducidad está en el pasado', function () {
    actingAs($this->user)
        ->put(route('vehicles.share.update', $this->vehicle), ['share_expires_at' => '2020-01-01'])
        ->assertSessionHasErrors(['share_expires_at' => 'La fecha de caducidad no puede ser anterior a hoy.']);

    expect($this->vehicle->fresh()->share_expires_at)->toBeNull();
});

test('la ficha recibe la caducidad del enlace principal como día y no como fecha con hora', function () {
    $tomorrow = today()->addDay()->toDateString();

    actingAs($this->user)
        ->put(route('vehicles.share.update', $this->vehicle), ['share_expires_at' => $tomorrow])
        ->assertSessionHasNoErrors();

    actingAs($this->user)
        ->get(route('vehicles.show', $this->vehicle))
        ->assertInertia(fn ($page) => $page->where('vehicle.share_expires_at', $tomorrow));
});

test('los formularios de compartir enseñan los errores y el botón de crear enlace no lleva + al cancelar', function () {
    $links = file_get_contents(resource_path('js/Components/VehicleShareLinks.vue'));
    $show = file_get_contents(resource_path('js/Pages/Vehicle/Show.vue'));

    expect($links)
        ->toContain('errors.name')
        ->toContain('errors.expires_at')
        ->toContain('<Plus v-if="!showForm"')
        ->not->toContain('<Plus class="h-4 w-4" /> {{ showForm');

    expect($show)
        ->toContain('shareErrors.share_expires_at')
        ->toContain('onError: (errors)');
});
