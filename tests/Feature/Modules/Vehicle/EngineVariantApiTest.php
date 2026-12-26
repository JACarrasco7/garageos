<?php

use App\Modules\Vehicle\Models\EngineVariant;

use function Pest\Laravel\getJson;

test('devuelve una sola entrada por motor, con las dos fuentes y ordenada por matriculaciones', function () {
    EngineVariant::factory()->create([
        'brand' => 'Volkswagen', 'model' => 'GOLF', 'commercial_name' => '1.4 TSI 125 CV',
        'fuel_type' => 'gasolina', 'engine_cc' => 1395, 'power_kw' => 92, 'co2' => 120,
        'year_from' => 2015, 'year_to' => 2018, 'source' => 'dgt', 'registrations' => 1500,
    ]);
    EngineVariant::factory()->create([
        'brand' => 'Volkswagen', 'model' => 'Golf', 'commercial_name' => '1.4 TSI 92 kW',
        'fuel_type' => 'gasolina', 'engine_cc' => 1395, 'power_kw' => 92, 'co2' => 119,
        'year_from' => 2016, 'year_to' => 2020, 'source' => 'boe', 'registrations' => 800,
    ]);
    EngineVariant::factory()->create([
        'brand' => 'Volkswagen', 'model' => 'Golf', 'commercial_name' => '2.0 TDI 150 CV',
        'fuel_type' => 'diesel', 'engine_cc' => 1968, 'power_kw' => 110, 'co2' => 125,
        'year_from' => 2017, 'year_to' => null, 'source' => 'dgt', 'registrations' => 2400,
    ]);

    getJson(route('api.vehicles.engines', ['brand' => 'vw', 'model' => 'golf']))
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.fuel_type', 'diesel')
        ->assertJsonPath('0.engine_cc', 1968)
        ->assertJsonPath('0.power_kw', 110)
        ->assertJsonPath('0.power_cv', 150)
        ->assertJsonPath('0.co2', 125)
        ->assertJsonPath('0.year_from', 2017)
        ->assertJsonPath('0.year_to', null)
        ->assertJsonPath('0.commercial_name', '2.0 TDI 150 CV')
        ->assertJsonPath('0.sources', ['dgt'])
        ->assertJsonPath('1.fuel_type', 'gasolina')
        ->assertJsonPath('1.engine_cc', 1395)
        ->assertJsonPath('1.power_cv', 125)
        ->assertJsonPath('1.co2', 120)
        ->assertJsonPath('1.year_from', 2015)
        ->assertJsonPath('1.year_to', 2020)
        ->assertJsonPath('1.commercial_name', '1.4 TSI 125 CV')
        ->assertJsonPath('1.sources', ['dgt', 'boe']);
});

test('casa marca y modelo sin mayúsculas ni acentos', function () {
    EngineVariant::factory()->create([
        'brand' => 'Seat', 'model' => 'León', 'fuel_type' => 'gasolina',
        'engine_cc' => 1498, 'power_kw' => 110, 'year_from' => 2019, 'source' => 'boe', 'registrations' => 10,
    ]);
    EngineVariant::factory()->create([
        'brand' => 'Citroën', 'model' => 'C3 Aircross', 'fuel_type' => 'diesel',
        'engine_cc' => 1499, 'power_kw' => 75, 'year_from' => 2018, 'source' => 'dgt', 'registrations' => 10,
    ]);
    EngineVariant::factory()->create([
        'brand' => 'Mercedes-Benz', 'model' => 'Clase A', 'fuel_type' => 'diesel',
        'engine_cc' => 1461, 'power_kw' => 85, 'year_from' => 2018, 'source' => 'dgt', 'registrations' => 10,
    ]);

    getJson(route('api.vehicles.engines', ['brand' => 'SEAT', 'model' => 'LEON']))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.engine_cc', 1498);

    getJson(route('api.vehicles.engines', ['brand' => 'citroen', 'model' => 'c3 aircross']))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.engine_cc', 1499);

    getJson(route('api.vehicles.engines', ['brand' => 'mercedes', 'model' => 'clase a']))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.engine_cc', 1461);
});

test('filtra por año y por combustible', function () {
    EngineVariant::factory()->create([
        'brand' => 'Seat', 'model' => 'Ibiza', 'fuel_type' => 'gasolina',
        'engine_cc' => 999, 'power_kw' => 70, 'year_from' => 2015, 'year_to' => 2018, 'source' => 'dgt', 'registrations' => 10,
    ]);
    EngineVariant::factory()->create([
        'brand' => 'Seat', 'model' => 'Ibiza', 'fuel_type' => 'diesel',
        'engine_cc' => 1422, 'power_kw' => 70, 'year_from' => 2019, 'year_to' => null, 'source' => 'dgt', 'registrations' => 10,
    ]);

    getJson(route('api.vehicles.engines', ['brand' => 'seat', 'model' => 'ibiza', 'year' => 2020]))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.fuel_type', 'diesel');

    getJson(route('api.vehicles.engines', ['brand' => 'seat', 'model' => 'ibiza', 'year' => 2017, 'fuel' => 'Diésel']))
        ->assertOk()
        ->assertJsonCount(0);

    getJson(route('api.vehicles.engines', ['brand' => 'seat', 'model' => 'ibiza', 'year' => 2017, 'fuel' => 'gasolina']))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.engine_cc', 999);

    getJson(route('api.vehicles.engines', ['brand' => 'seat', 'model' => 'ibiza', 'fuel' => 'diesel']))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.engine_cc', 1422);
});

test('devuelve como máximo 30 motores', function () {
    foreach (range(1, 35) as $i) {
        EngineVariant::factory()->create([
            'brand' => 'Seat', 'model' => 'Ibiza', 'fuel_type' => 'gasolina',
            'engine_cc' => 1000 + $i, 'power_kw' => 50 + $i,
            'year_from' => 2020, 'source' => 'dgt', 'registrations' => $i + 3,
        ]);
    }

    $response = getJson(route('api.vehicles.engines', ['brand' => 'seat', 'model' => 'ibiza']))
        ->assertOk()
        ->assertJsonCount(30);

    expect($response->json('0.engine_cc'))->toBe(1035)
        ->and($response->json('29.engine_cc'))->toBe(1006);
});

test('descarta los motores con menos de 3 matriculaciones en total', function () {
    EngineVariant::factory()->create([
        'brand' => 'Seat', 'model' => 'Ibiza', 'fuel_type' => 'gasolina',
        'engine_cc' => 999, 'power_kw' => 70, 'year_from' => 2020, 'source' => 'dgt', 'registrations' => 1,
    ]);
    EngineVariant::factory()->create([
        'brand' => 'Seat', 'model' => 'Ibiza', 'fuel_type' => 'gasolina',
        'engine_cc' => 999, 'power_kw' => 70, 'year_from' => 2020, 'source' => 'boe', 'registrations' => 1,
    ]);
    EngineVariant::factory()->create([
        'brand' => 'Seat', 'model' => 'Ibiza', 'fuel_type' => 'gasolina',
        'engine_cc' => 1000, 'power_kw' => 70, 'year_from' => 2020, 'source' => 'dgt', 'registrations' => 2,
    ]);
    EngineVariant::factory()->create([
        'brand' => 'Seat', 'model' => 'Ibiza', 'fuel_type' => 'gasolina',
        'engine_cc' => 1000, 'power_kw' => 70, 'year_from' => 2020, 'source' => 'boe', 'registrations' => 2,
    ]);
    EngineVariant::factory()->create([
        'brand' => 'Seat', 'model' => 'Ibiza', 'fuel_type' => 'diesel',
        'engine_cc' => 1422, 'power_kw' => 70, 'year_from' => 2020, 'source' => 'dgt', 'registrations' => 1,
    ]);
    EngineVariant::factory()->create([
        'brand' => 'Seat', 'model' => 'Ibiza', 'fuel_type' => 'diesel',
        'engine_cc' => 1001, 'power_kw' => 70, 'year_from' => 2020, 'source' => 'dgt', 'registrations' => 3,
    ]);

    $response = getJson(route('api.vehicles.engines', ['brand' => 'seat', 'model' => 'ibiza']))
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.engine_cc', 1000)
        ->assertJsonPath('1.engine_cc', 1001);

    expect($response->json('0.sources'))->toBe(['dgt', 'boe']);
});

test('devuelve una lista vacía si no hay motores', function () {
    getJson(route('api.vehicles.engines', ['brand' => 'seat', 'model' => 'no-existe']))
        ->assertOk()
        ->assertExactJson([]);
});

test('rechaza peticiones sin marca, modelo, año o combustible válidos', function (array $params) {
    getJson(route('api.vehicles.engines', $params))->assertStatus(422);
})->with([
    'sin marca' => [['model' => 'ibiza']],
    'sin modelo' => [['brand' => 'seat']],
    'sin marca ni modelo' => [[]],
    'año no numérico' => [['brand' => 'seat', 'model' => 'ibiza', 'year' => 'abc']],
    'año demasiado antiguo' => [['brand' => 'seat', 'model' => 'ibiza', 'year' => 1800]],
    'año futuro' => [['brand' => 'seat', 'model' => 'ibiza', 'year' => now()->year + 5]],
    'combustible inválido' => [['brand' => 'seat', 'model' => 'ibiza', 'fuel' => 'carbon']],
    'combustible otro' => [['brand' => 'seat', 'model' => 'ibiza', 'fuel' => 'otro']],
]);
