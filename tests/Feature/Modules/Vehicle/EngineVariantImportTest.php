<?php

use App\Enums\FuelType;
use App\Modules\Vehicle\Models\EngineVariant;

function engineCsvPath(string $content): string
{
    $path = tempnam(sys_get_temp_dir(), 'engine_variants_test_');
    file_put_contents($path, $content);

    return $path;
}

afterEach(function () {
    foreach (glob(sys_get_temp_dir().'/engine_variants_test_*') ?: [] as $file) {
        @unlink($file);
    }
});

test('importa el CSV de ejemplo y guarda todos los campos', function () {
    $this->artisan('engines:import', ['file' => base_path('tests/fixtures/engines.csv')])
        ->expectsOutputToContain('Motores creados: 6. Actualizados: 0. Descartados: 0.')
        ->assertExitCode(0);

    expect(EngineVariant::count())->toBe(6);

    $golf = EngineVariant::where('brand', 'Volkswagen')->where('model', 'golf')->where('source', 'dgt')->sole();

    expect($golf->fuel_type)->toBe(FuelType::Gasoline)
        ->and($golf->commercial_name)->toBe('1.4 TSI 125 CV')
        ->and($golf->engine_cc)->toBe(1395)
        ->and($golf->power_kw)->toBe(92.0)
        ->and($golf->co2)->toBe(120)
        ->and($golf->year_from)->toBe(2015)
        ->and($golf->year_to)->toBe(2018)
        ->and($golf->source)->toBe('dgt')
        ->and($golf->source_ref)->toBe('DGT-001')
        ->and($golf->registrations)->toBe(1500);

    $tesla = EngineVariant::where('brand', 'Tesla')->sole();

    expect($tesla->fuel_type)->toBe(FuelType::Electric)
        ->and($tesla->engine_cc)->toBeNull()
        ->and($tesla->commercial_name)->toBeNull();

    expect(EngineVariant::where('brand', 'Mercedes-Benz')->sole()->model)->toBe('clase a');
});

test('repetir la importación actualiza sin duplicar', function () {
    $fixture = base_path('tests/fixtures/engines.csv');

    $this->artisan('engines:import', ['file' => $fixture])->assertExitCode(0);
    $this->artisan('engines:import', ['file' => $fixture])
        ->expectsOutputToContain('Motores creados: 0. Actualizados: 6. Descartados: 0.')
        ->assertExitCode(0);

    expect(EngineVariant::count())->toBe(6);

    $path = engineCsvPath(
        "brand,model,commercial_name,fuel_type,engine_cc,power_kw,co2,year_from,year_to,source,source_ref,registrations\n"
        ."VW,Golf,1.4 tsi 125 cv,Gasolina,1395,92.00,118,2015,2019,DGT,DGT-001,4321\n"
    );

    $this->artisan('engines:import', ['file' => $path])
        ->expectsOutputToContain('Motores creados: 0. Actualizados: 1. Descartados: 0.')
        ->assertExitCode(0);

    expect(EngineVariant::count())->toBe(6);

    $golf = EngineVariant::where('brand', 'Volkswagen')
        ->where('source', 'dgt')
        ->where('engine_cc', 1395)
        ->sole();

    expect($golf->model)->toBe('Golf')
        ->and($golf->registrations)->toBe(4321)
        ->and($golf->co2)->toBe(118)
        ->and($golf->year_to)->toBe(2019);
});

test('salta las filas inválidas con su número de línea y sigue con el resto', function () {
    $csv = "brand,model,commercial_name,fuel_type,engine_cc,power_kw,co2,year_from,year_to,source,source_ref,registrations\n"
        ."seat,ibiza,1.0,gasolina,999,70,110,2020,,dgt,,100\n"
        ."seat,ibiza,,gasolina,,70,110,2020,,dgt,,100\n"
        ."vw,polo,,electrico,1000,70,0,2020,,dgt,,100\n"
        ."seat,arona,,diesel,1600,85,120,2020,2018,dgt,,100\n"
        ."seat,ateca,,dgt,1600,85,120,2020,,otro,,100\n"
        ."seat,tarraco,,diesel,1968,110,130,2020,,dgt,,200\n";

    $this->artisan('engines:import', ['file' => engineCsvPath($csv)])
        ->expectsOutputToContain('Línea 3:')
        ->expectsOutputToContain('Línea 4:')
        ->expectsOutputToContain('Línea 5:')
        ->expectsOutputToContain('Línea 6:')
        ->expectsOutputToContain('Motores creados: 2. Actualizados: 0. Descartados: 4.')
        ->assertExitCode(0);

    expect(EngineVariant::orderBy('model')->pluck('model')->all())->toBe(['ibiza', 'tarraco']);
});

test('acepta BOM y separador punto y coma', function () {
    $csv = "\xEF\xBB\xBFbrand;model;commercial_name;fuel_type;engine_cc;power_kw;co2;year_from;year_to;source;source_ref;registrations\r\n"
        ."seat;ibiza;;gasolina;999;70;110;2020;;dgt;;10\r\n";

    $this->artisan('engines:import', ['file' => engineCsvPath($csv)])
        ->expectsOutputToContain('Motores creados: 1. Actualizados: 0. Descartados: 0.')
        ->assertExitCode(0);

    expect(EngineVariant::sole()->registrations)->toBe(10);
});

test('falla con un mensaje claro si el fichero no existe', function () {
    $this->artisan('engines:import', ['file' => sys_get_temp_dir().'/no-existe-engines.csv'])
        ->expectsOutputToContain('No se puede leer el fichero')
        ->assertExitCode(1);
});

test('falla si la cabecera no trae las columnas obligatorias', function () {
    $path = engineCsvPath("model,fuel_type,power_kw,year_from,source\nibiza,gasolina,70,2020,dgt\n");

    $this->artisan('engines:import', ['file' => $path])
        ->expectsOutputToContain('Faltan columnas en la cabecera: brand')
        ->assertExitCode(1);

    expect(EngineVariant::count())->toBe(0);
});

test('falla si el fichero no está en UTF-8', function () {
    $path = engineCsvPath("br\xE9and,model,fuel_type,power_kw,year_from,source\nseat,ibiza,gasolina,70,2020,dgt\n");

    $this->artisan('engines:import', ['file' => $path])
        ->expectsOutputToContain('UTF-8')
        ->assertExitCode(1);

    expect(EngineVariant::count())->toBe(0);
});

test('importa dos veces una muestra del CSV de database/data sin duplicar', function () {
    $lines = file(base_path('database/data/motores.csv'), FILE_IGNORE_NEW_LINES);
    $path = engineCsvPath(implode("\n", array_slice($lines, 0, 6))."\n");

    $this->artisan('engines:import', ['file' => $path])->assertExitCode(0);
    $created = EngineVariant::count();

    expect($created)->toBe(5);

    $this->artisan('engines:import', ['file' => $path])
        ->expectsOutputToContain('Motores creados: 0. Actualizados: 5. Descartados: 0.')
        ->assertExitCode(0);

    expect(EngineVariant::count())->toBe(5);
});

test('salta la fila con texto que no es UTF-8 y sigue con las demás', function () {
    $csv = "brand,model,commercial_name,fuel_type,engine_cc,power_kw,co2,year_from,year_to,source,source_ref,registrations\n"
        ."seat,ibiza,,gasolina,999,70,110,2020,,dgt,,100\n"
        ."seat,le\xF3n,,gasolina,999,70,110,2020,,dgt,,100\n"
        ."seat,arona,,gasolina,999,70,110,2020,,dgt,,100\n";

    $this->artisan('engines:import', ['file' => engineCsvPath($csv)])
        ->expectsOutputToContain('Línea 3:')
        ->expectsOutputToContain('Motores creados: 2. Actualizados: 0. Descartados: 1.')
        ->assertExitCode(0);

    expect(EngineVariant::count())->toBe(2);
});

test('lee la columna opcional year_counts y al repetir actualiza sin duplicar', function () {
    $csv = "brand,model,commercial_name,fuel_type,engine_cc,power_kw,co2,year_from,year_to,source,source_ref,registrations,year_counts\n"
        ."seat,ibiza,,gasolina,999,70,110,2006,,dgt,,100,2005:2;2006:34\n";

    $this->artisan('engines:import', ['file' => engineCsvPath($csv)])
        ->expectsOutputToContain('Motores creados: 1. Actualizados: 0. Descartados: 0.')
        ->assertExitCode(0);

    expect(EngineVariant::sole()->year_counts)->toEqual([2005 => 2, 2006 => 34]);

    $csv2 = "brand,model,commercial_name,fuel_type,engine_cc,power_kw,co2,year_from,year_to,source,source_ref,registrations,year_counts\n"
        ."seat,ibiza,,gasolina,999,70,110,2006,,dgt,,222,2006:50\n";

    $this->artisan('engines:import', ['file' => engineCsvPath($csv2)])
        ->expectsOutputToContain('Motores creados: 0. Actualizados: 1. Descartados: 0.')
        ->assertExitCode(0);

    expect(EngineVariant::count())->toBe(1)
        ->and(EngineVariant::sole()->registrations)->toBe(222)
        ->and(EngineVariant::sole()->year_counts)->toEqual([2006 => 50]);
});

test('descarta filas con year_counts mal escrito y sigue con las demás', function () {
    $csv = "brand,model,commercial_name,fuel_type,engine_cc,power_kw,co2,year_from,year_to,source,source_ref,registrations,year_counts\n"
        ."seat,ibiza,,gasolina,999,70,110,2006,,dgt,,100,2005:2;2006:34\n"
        ."seat,leon,,gasolina,999,70,110,2006,,dgt,,100,2006-34\n"
        ."seat,arona,,gasolina,999,70,110,2006,,dgt,,100,1800:5\n";

    $this->artisan('engines:import', ['file' => engineCsvPath($csv)])
        ->expectsOutputToContain('Línea 3:')
        ->expectsOutputToContain('Línea 4:')
        ->expectsOutputToContain('Motores creados: 1. Actualizados: 0. Descartados: 2.')
        ->assertExitCode(0);

    expect(EngineVariant::count())->toBe(1);
});

test('un CSV sin la columna year_counts no borra los datos anuales que ya hubiera', function () {
    $withColumn = "brand,model,commercial_name,fuel_type,engine_cc,power_kw,co2,year_from,year_to,source,source_ref,registrations,year_counts\n"
        ."seat,ibiza,,gasolina,999,70,110,2006,,dgt,,100,2006:34\n";
    $this->artisan('engines:import', ['file' => engineCsvPath($withColumn)])->assertExitCode(0);

    $withoutColumn = "brand,model,commercial_name,fuel_type,engine_cc,power_kw,co2,year_from,year_to,source,source_ref,registrations\n"
        ."seat,ibiza,,gasolina,999,70,110,2006,,dgt,,150\n";
    $this->artisan('engines:import', ['file' => engineCsvPath($withoutColumn)])
        ->expectsOutputToContain('Motores creados: 0. Actualizados: 1. Descartados: 0.')
        ->assertExitCode(0);

    expect(EngineVariant::sole()->year_counts)->toEqual([2006 => 34])
        ->and(EngineVariant::sole()->registrations)->toBe(150);
});
