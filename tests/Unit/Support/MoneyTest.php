<?php

use App\Support\Money;

test('F13: lee importes con coma o punto decimal y con separadores de miles', function (mixed $entrada, float $esperado) {
    expect(Money::parse($entrada))->toBe($esperado);
})->with([
    'numero' => [234.5, 234.5],
    'entero' => [1200, 1200.0],
    'coma decimal' => ['234,50', 234.5],
    'punto decimal' => ['234.50', 234.5],
    'miles con punto y coma decimal' => ['1.234,56', 1234.56],
    'miles con coma y punto decimal' => ['1,234.56', 1234.56],
    'millones con puntos' => ['1.234.567', 1234567.0],
    'miles con punto' => ['18.450', 18450.0],
    'con simbolo de euro' => ['1.234,56 €', 1234.56],
    'con moneda detras' => ['1,234.50 EUR', 1234.5],
    'con espacios' => [' 1 234,50 ', 1234.5],
    'cero con coma decimal' => ['0,125', 0.125],
    'cero con punto decimal' => ['0.125', 0.125],
    'cero coma cinco' => ['0,5', 0.5],
    'negativo con coma decimal' => ['-0,125', -0.125],
]);

test('F13: rechaza lo que no es un importe', function (mixed $entrada) {
    expect(Money::parse($entrada))->toBeNull();
})->with([
    'texto' => ['no es un numero'],
    'vacio' => [''],
    'letras y cifras' => ['12abc34'],
    'nulo' => [null],
    'booleano' => [true],
]);
