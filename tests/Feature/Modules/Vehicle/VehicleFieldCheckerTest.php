<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Services\VehicleDataLookup;
use App\Modules\Vehicle\Support\VehicleFieldChecker;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\actingAs;

test('comprueba cada campo y devuelve ok, dudoso o no valido con motivo en español', function (string $field, mixed $value, string $expected, ?string $reasonContains = null) {
    $result = app(VehicleFieldChecker::class)->check([$field => $value]);
    $entry = $result[$field] ?? null;

    expect($entry)->not->toBeNull()
        ->and($entry['estado'])->toBe($expected);

    if ($reasonContains !== null) {
        expect((string) $entry['motivo'])->toContain($reasonContains);
    }

    if ($expected !== VehicleFieldChecker::OK) {
        expect((string) $entry['motivo'])->not->toBe('');
    }
})->with([
    'bastidor ok' => ['bastidor', 'WVWZZZ1KZAW000001', 'ok'],
    'bastidor con I' => ['bastidor', 'WVWZZZ1KZAW00000I', 'no_valido', '17 caracteres'],
    'bastidor con O' => ['bastidor', 'WVWZZZ1KZAW00000O', 'no_valido', '17 caracteres'],
    'bastidor con Q' => ['bastidor', 'WVWZZZ1KZAW00000Q', 'no_valido', '17 caracteres'],
    'bastidor corto' => ['bastidor', 'WVWZZZ1KZ', 'no_valido', '17 caracteres'],
    'matricula actual' => ['matricula', '1234 BCD', 'ok'],
    'matricula provincial' => ['matricula', 'M-1234-AB', 'ok'],
    'matricula especial' => ['matricula', 'H1234AB', 'ok'],
    'matricula extranjera' => ['matricula', 'AB-123-CD', 'dudoso', 'No parece una matrícula española'],
    'matricula invalida' => ['matricula', '12', 'no_valido', 'formato'],
    'homologacion ok' => ['homologacion', 'e9*2001/116*0051*00', 'ok'],
    'homologacion mala' => ['homologacion', 'ABC-123', 'no_valido', 'e9*2001'],
    'tara menor que mma' => ['tara_kg', 1325, 'ok'],
    'cilindrada ok' => ['cilindrada_cc', 1896, 'ok'],
    'cilindrada enorme' => ['cilindrada_cc', 999999, 'no_valido', 'cilindrada'],
    'cilindrada diminuta' => ['cilindrada_cc', 10, 'no_valido', 'cilindrada'],
    'plazas ok' => ['plazas', 5, 'ok'],
    'plazas de mas' => ['plazas', 12, 'no_valido', 'plazas'],
    'largo ok' => ['largo_mm', 4204, 'ok'],
    'largo enorme' => ['largo_mm', 99999, 'no_valido', 'largo'],
    'ancho enorme' => ['ancho_mm', 9999, 'no_valido', 'ancho'],
    'alto diminuto' => ['alto_mm', 10, 'no_valido', 'alto'],
    'batalla ok' => ['batalla_mm', 2578, 'ok'],
    'fecha ok' => ['fecha_matriculacion', '2008-03-14', 'ok'],
    'fecha de 1899' => ['fecha_matriculacion', '1899-12-31', 'no_valido', '1900'],
    'fecha futura' => ['fecha_matriculacion', now()->addDay()->toDateString(), 'no_valido', '1900'],
    'fecha que no existe' => ['fecha_matriculacion', '2020-02-31', 'no_valido', 'existe'],
]);

test('relaciona tara y mma, batalla y largo, y cv con kw', function () {
    $checker = app(VehicleFieldChecker::class);

    $results = $checker->check([
        'tara_kg' => 1840,
        'mma_kg' => 1325,
        'largo_mm' => 4000,
        'batalla_mm' => 4100,
        'potencia_kw' => 100,
        'potencia_cv' => 150,
    ]);

    expect($results['tara_kg']['estado'])->toBe('no_valido')
        ->and($results['batalla_mm']['estado'])->toBe('no_valido')
        ->and($results['batalla_mm']['motivo'])->toContain('menor que el largo')
        ->and($results['potencia_cv']['estado'])->toBe('dudoso')
        ->and($results['potencia_cv']['motivo'])->toContain('1,36');
});

test('con un margen del 3 por ciento los cv cuadran con los kw', function () {
    $checker = app(VehicleFieldChecker::class);

    expect($checker->check(['potencia_kw' => 100, 'potencia_cv' => 136])['potencia_cv']['estado'])->toBe('ok')
        ->and($checker->check(['potencia_kw' => 100, 'potencia_cv' => 140])['potencia_cv']['estado'])->toBe('ok')
        ->and($checker->check(['potencia_kw' => 100, 'potencia_cv' => 146])['potencia_cv']['estado'])->toBe('dudoso');
});

test('avisa si el bastidor o la matricula no son los del coche', function () {
    $vehicle = Vehicle::factory()->make(['plate' => '1234BCD', 'vin' => 'WVWZZZ1KZAW000001']);

    $results = app(VehicleFieldChecker::class)->check([
        'bastidor' => 'WVWZZZ1KZAW999999',
        'matricula' => '9999ZZZ',
    ], $vehicle);

    expect($results['bastidor']['estado'])->toBe('dudoso')
        ->and($results['bastidor']['identidad'] ?? false)->toBeTrue()
        ->and($results['matricula']['estado'])->toBe('dudoso')
        ->and($results['matricula']['motivo'])->toContain('no es la de este coche');
});

test('el alta a mano usa la misma comprobacion y pide confirmar lo dudoso', function () {
    $user = User::factory()->create();
    $garage = Garage::factory()->create(['user_id' => $user->id]);
    $payload = [
        'garage_id' => $garage->id,
        'plate' => 'AB123CD',
        'brand' => 'Seat',
        'model' => 'León',
        'year' => 2020,
        'fuel_type' => 'gasolina',
        'current_km' => 50000,
    ];

    actingAs($user)->post(route('vehicles.store'), $payload)->assertSessionHasErrors('plate');
    expect(Vehicle::count())->toBe(0);

    actingAs($user)->post(route('vehicles.store'), [...$payload, 'confirmar' => ['matricula']])
        ->assertSessionHasNoErrors();
    expect(Vehicle::count())->toBe(1);
});

test('el alta a mano rechaza campos no validos', function () {
    $user = User::factory()->create();
    $garage = Garage::factory()->create(['user_id' => $user->id]);

    actingAs($user)->post(route('vehicles.store'), [
        'garage_id' => $garage->id,
        'plate' => '1234BCD',
        'vin' => 'WVWZZZ1KZAW00000I',
        'brand' => 'Seat',
        'model' => 'León',
        'year' => 2020,
        'fuel_type' => 'gasolina',
        'current_km' => 50000,
    ])->assertSessionHasErrors('vin');

    expect(Vehicle::count())->toBe(0);
});

test('el alta ofrece foto, busqueda y relleno a mano en ese orden y revisa antes de guardar', function () {
    $create = file_get_contents(resource_path('js/Pages/Vehicle/Create.vue'));
    $form = file_get_contents(resource_path('js/Components/VehicleForm.vue'));
    $read = file_get_contents(resource_path('js/Pages/Documents/Read.vue'));

    $posFoto = strpos($create, '1. Foto de la ficha técnica');
    $posBuscar = strpos($create, '2. Buscar por matrícula o bastidor');
    $posMano = strpos($create, '3. Rellenar a mano');

    expect($posFoto)->not->toBeFalse()
        ->and($posBuscar)->not->toBeFalse()
        ->and($posMano)->not->toBeFalse()
        ->and($posFoto)->toBeLessThan($posBuscar)
        ->and($posBuscar)->toBeLessThan($posMano)
        ->and($create)->toContain('VehicleForm')
        ->and($create)->toContain('Rellena los datos a mano')
        ->and($form)->toContain('¿Es este tu coche?')
        ->and($form)->toContain('applyPrefill')
        ->and($read)->toContain('checkPhotoQuality')
        ->and($read)->toContain('Usarla igualmente')
        ->and($read)->toContain('Confirmo este valor');
});

test('la consulta por matricula anade las comprobaciones cuando algo no cuadra', function () {
    $user = User::factory()->create();
    config(['services.vehicle_lookup.apivehiculo.api_key' => 'clave-prueba']);
    $this->app->forgetInstance(VehicleDataLookup::class);

    Http::fake([
        '*' => Http::response([
            'data' => ['brand' => 'SEAT', 'model' => 'LEON', 'powerHP' => '150', 'powerKW' => '150', 'grossVehicleWeight' => '1000', 'weight' => 1400],
        ], 200),
    ]);

    $response = actingAs($user)
        ->post(route('vehicles.lookup'), ['plate' => 'AB-123-CD'])
        ->assertOk();

    expect($response->json('campos.matricula.estado'))->toBe('dudoso')
        ->and($response->json('campos.matricula.motivo'))->toContain('No parece una matrícula española');
});
