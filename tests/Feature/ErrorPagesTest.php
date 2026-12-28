<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\actingAs;

test('las páginas de error enseñan el aviso en español y un enlace para volver', function (int $code, string $title) {
    Route::middleware('web')->get("/_errores/{$code}", fn () => abort($code));

    $this->get("/_errores/{$code}")
        ->assertStatus($code)
        ->assertSee($title)
        ->assertSee('Volver al inicio')
        ->assertSee('href="'.url('/').'"', false)
        ->assertDontSee('exception')
        ->assertDontSee('Whoops');
})->with([
    '403' => [403, 'Acceso denegado'],
    '419' => [419, 'La sesión ha caducado'],
    '429' => [429, 'Demasiados intentos'],
    '500' => [500, 'Algo ha fallado'],
    '503' => [503, 'Servicio no disponible'],
]);

test('entrar en un coche ajeno enseña la página 403 en español', function () {
    $owner = User::factory()->create();
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($owner))->create();

    actingAs(User::factory()->create())->get(route('vehicles.show', $vehicle))
        ->assertForbidden()
        ->assertSee('Acceso denegado')
        ->assertDontSee('This action is unauthorized.');
});
