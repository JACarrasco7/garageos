<?php

use Illuminate\Support\Facades\Process;

test('la prueba de restauración no hace nada fuera del equipo local', function () {
    $result = Process::path(base_path())
        ->env(['APP_ENV' => 'testing'])
        ->run([PHP_BINARY, 'scripts/probar-copia.php']);

    expect($result->failed())->toBeTrue()
        ->and($result->errorOutput())->toContain('Solo en local.');
});
