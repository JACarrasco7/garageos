<?php

use App\Models\User;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\UploadedFile;

use function Pest\Laravel\actingAs;

test('importa un CSV de Excel en español y salta lo repetido o incompleto', function () {
    $user = User::factory()->create();
    $csv = "\xEF\xBB\xBFMatrícula;Marca;Modelo;Año;Combustible;Kilómetros\n"
        ."1234 bbb;Seat;León;2018;Diésel;120.500\n"
        ."1234BBB;Seat;León;2018;Diésel;120500\n"
        .";Opel;Corsa;2010;gasolina;1000\n";

    actingAs($user)
        ->post(route('vehicles.import.store'), ['file' => UploadedFile::fake()->createWithContent('coches.csv', $csv)])
        ->assertRedirect(route('vehicles.index'))
        ->assertSessionHas('success', 'Coches importados: 1. Filas no válidas o repetidas: 2.');

    $vehicle = Vehicle::sole();

    expect($vehicle->plate)->toBe('1234BBB')
        ->and($vehicle->model)->toBe('León')
        ->and($vehicle->fuel_type->value)->toBe('diesel')
        ->and($vehicle->current_km)->toBe(120500)
        ->and($vehicle->garage->user_id)->toBe($user->id);
});
