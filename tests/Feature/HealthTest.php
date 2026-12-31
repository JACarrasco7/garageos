<?php

use Illuminate\Support\Facades\DB;

test('la pagina de salud responde bien con base, cache y disco correctos', function () {
    $this->get('/up')->assertOk();
});

test('la pagina de salud falla si la base no responde', function () {
    DB::shouldReceive('select')->andThrow(new RuntimeException('sin base'));

    $this->get('/up')->assertStatus(500);
});
