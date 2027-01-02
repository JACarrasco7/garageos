<?php

use App\Models\User;
use App\Modules\Maintenance\Models\Workshop;

function osmJsonPath(string $payload): string
{
    $path = tempnam(sys_get_temp_dir(), 'osm_workshops_test_');
    file_put_contents($path, $payload);

    return $path;
}

afterEach(function () {
    foreach (glob(sys_get_temp_dir().'/osm_workshops_test_*') ?: [] as $file) {
        @unlink($file);
    }
});

test('importa el JSON de ejemplo como talleres sin reclamar y verificados', function () {
    $this->artisan('workshops:import-osm', ['file' => base_path('tests/fixtures/osm-workshops.json')])
        ->expectsOutputToContain('Talleres creados: 3. Actualizados: 0. Reclamados sin tocar: 0. Descartados: 0.')
        ->assertExitCode(0);

    expect(Workshop::count())->toBe(3);

    $node = Workshop::where('source_id', 'node/1001')->sole();

    expect($node->name)->toBe('Talleres Huelva Motor')
        ->and($node->user_id)->toBeNull()
        ->and($node->isUnowned())->toBeTrue()
        ->and($node->is_verified)->toBeTrue()
        ->and($node->source)->toBe('osm')
        ->and($node->attribution())->toBe('OpenStreetMap')
        ->and($node->address)->toBe('Calle Mayor 12')
        ->and($node->city)->toBe('Huelva')
        ->and($node->province)->toBe('Huelva')
        ->and((float) $node->lat)->toBe(37.254321)
        ->and((float) $node->lng)->toBe(-7.204567)
        ->and($node->phone)->toBe('+34 959 123 456')
        ->and($node->email)->toBe('hola@huelvamotor.es')
        ->and($node->website)->toBe('https://huelvamotor.es')
        ->and($node->opening_hours)->toBe('Mo-Fr 09:00-18:00');

    $way = Workshop::where('source_id', 'way/2002')->sole();

    expect($way->name)->toBe('Neumáticos del Sur')
        ->and((float) $way->lat)->toBe(37.3)
        ->and((float) $way->lng)->toBe(-7.25)
        ->and($way->address)->toBe('Avenida del Puerto 5')
        ->and($way->phone)->toBe('+34 959 654 321')
        ->and($way->website)->toBe('https://www.neumaticosdelsur.es');
});

test('reimportar actualiza sin duplicar y no pisa las fichas ya reclamadas', function () {
    $fixture = base_path('tests/fixtures/osm-workshops.json');

    $this->artisan('workshops:import-osm', ['file' => $fixture])->assertExitCode(0);
    $this->artisan('workshops:import-osm', ['file' => $fixture])
        ->expectsOutputToContain('Talleres creados: 0. Actualizados: 3. Reclamados sin tocar: 0. Descartados: 0.')
        ->assertExitCode(0);

    expect(Workshop::count())->toBe(3);

    $owner = User::factory()->create();
    $claimed = Workshop::where('source_id', 'node/1001')->sole();
    $claimed->update(['user_id' => $owner->id, 'name' => 'Nombre puesto por el taller']);

    $path = osmJsonPath(json_encode(['elements' => [
        [
            'type' => 'node',
            'id' => 1001,
            'lat' => 37.26,
            'lon' => -7.21,
            'tags' => ['shop' => 'car_repair', 'name' => 'Nombre de OpenStreetMap', 'phone' => '+34 959 000 000'],
        ],
        [
            'type' => 'node',
            'id' => 3003,
            'lat' => 37.39,
            'lon' => -6.01,
            'tags' => ['shop' => 'car_repair', 'name' => 'Mecánica Sevilla Centro'],
        ],
    ]]));

    $this->artisan('workshops:import-osm', ['file' => $path])
        ->expectsOutputToContain('Talleres creados: 0. Actualizados: 1. Reclamados sin tocar: 1. Descartados: 0.')
        ->assertExitCode(0);

    $claimed->refresh();

    expect(Workshop::count())->toBe(3)
        ->and($claimed->name)->toBe('Nombre puesto por el taller')
        ->and($claimed->user_id)->toBe($owner->id)
        ->and($claimed->phone)->toBe('+34 959 123 456')
        ->and(Workshop::where('source_id', 'node/3003')->sole()->name)->toBe('Mecánica Sevilla Centro');
});

test('importa dos veces una muestra del JSON de database/data sin duplicar', function () {
    $data = json_decode((string) file_get_contents(base_path('database/data/osm-talleres.json')), true, flags: JSON_THROW_ON_ERROR);
    $sample = array_slice(array_values(array_filter(
        $data['elements'],
        fn (array $element) => is_string($element['tags']['name'] ?? null),
    )), 0, 5);
    $path = osmJsonPath(json_encode(['elements' => $sample]));

    $this->artisan('workshops:import-osm', ['file' => $path])
        ->expectsOutputToContain('Talleres creados: 5. Actualizados: 0. Reclamados sin tocar: 0. Descartados: 0.')
        ->assertExitCode(0);

    $this->artisan('workshops:import-osm', ['file' => $path])
        ->expectsOutputToContain('Talleres creados: 0. Actualizados: 5. Reclamados sin tocar: 0. Descartados: 0.')
        ->assertExitCode(0);

    expect(Workshop::count())->toBe(5)
        ->and(Workshop::where('source_id', 'node/3935973227')->sole()->attribution())->toBe('OpenStreetMap');
});

test('descarta elementos sin nombre o sin coordenadas y sigue con el resto', function () {
    $path = osmJsonPath(json_encode(['elements' => [
        ['type' => 'way', 'id' => 10, 'tags' => ['shop' => 'car_repair', 'name' => 'Sin centro']],
        ['type' => 'node', 'id' => 11, 'lat' => 37.2, 'lon' => -7.2, 'tags' => ['shop' => 'car_repair']],
        ['type' => 'node', 'id' => 12, 'lat' => 200, 'lon' => -7.2, 'tags' => ['shop' => 'car_repair', 'name' => 'Coordenada imposible']],
        [
            'type' => 'node',
            'id' => 13,
            'lat' => 37.2,
            'lon' => -7.2,
            'tags' => [
                'shop' => 'car_repair',
                'name' => 'Bueno',
                'email' => 'no-es-un-correo',
                'website' => 'esto no es una web',
            ],
        ],
    ]]));

    $this->artisan('workshops:import-osm', ['file' => $path])
        ->expectsOutputToContain('Elemento way/10: Sin coordenadas')
        ->expectsOutputToContain('Elemento node/11: Sin nombre')
        ->expectsOutputToContain('Elemento node/12: Sin coordenadas')
        ->expectsOutputToContain('Talleres creados: 1. Actualizados: 0. Reclamados sin tocar: 0. Descartados: 3.')
        ->assertExitCode(0);

    $workshop = Workshop::sole();

    expect($workshop->name)->toBe('Bueno')
        ->and($workshop->email)->toBeNull()
        ->and($workshop->website)->toBeNull();
});

test('falla con un mensaje claro si el fichero no existe o no es de Overpass', function () {
    $this->artisan('workshops:import-osm', ['file' => sys_get_temp_dir().'/no-existe-osm.json'])
        ->expectsOutputToContain('No se puede leer el fichero')
        ->assertExitCode(1);

    $this->artisan('workshops:import-osm', ['file' => osmJsonPath('{"sin": "elements"}')])
        ->expectsOutputToContain('no es una respuesta JSON de Overpass válida')
        ->assertExitCode(1);

    $this->artisan('workshops:import-osm', ['file' => osmJsonPath('no es json')])
        ->expectsOutputToContain('no es una respuesta JSON de Overpass válida')
        ->assertExitCode(1);

    expect(Workshop::count())->toBe(0);
});

test('el directorio y la ficha muestran la atribución de OpenStreetMap', function () {
    $this->artisan('workshops:import-osm', ['file' => base_path('tests/fixtures/osm-workshops.json')])->assertExitCode(0);

    $this->get(route('workshops.public'))
        ->assertInertia(fn ($page) => $page
            ->has('workshops.data', 3)
            ->where('workshops.data.0.attribution', 'OpenStreetMap')
            ->has('places', 3)
            ->where('places.0.attribution', 'OpenStreetMap'));

    $workshop = Workshop::where('source_id', 'node/1001')->sole();

    $this->get(route('workshops.public.show', $workshop))
        ->assertInertia(fn ($page) => $page
            ->where('workshop.attribution', 'OpenStreetMap')
            ->where('workshop.is_unowned', true)
            ->where('workshop.place.attribution', 'OpenStreetMap'));

    $ordinary = Workshop::factory()->create(['is_verified' => true]);

    $this->get(route('workshops.public.show', $ordinary))
        ->assertInertia(fn ($page) => $page->where('workshop.attribution', null));
});

test('reconoce como el mismo un taller con igual nombre sin tildes y el mismo teléfono normalizado', function () {
    $existing = Workshop::query()->create([
        'user_id' => null, 'name' => 'Neumáticos del Sur', 'phone' => '+34 959 654 321',
        'lat' => 37.3000000, 'lng' => -7.2500000, 'is_verified' => true,
    ]);

    $path = osmJsonPath(json_encode(['elements' => [[
        'type' => 'node', 'id' => 51, 'lat' => 37.4, 'lon' => -7.3,
        'tags' => ['shop' => 'car_repair', 'name' => 'NEUMATICOS DEL SUR', 'phone' => '959654321'],
    ]]]));

    $this->artisan('workshops:import-osm', ['file' => $path])
        ->expectsOutputToContain('Talleres creados: 0. Actualizados: 1. Reclamados sin tocar: 0. Descartados: 0.')
        ->assertExitCode(0);

    expect(Workshop::count())->toBe(1)
        ->and($existing->fresh()->source_id)->toBe('node/51')
        ->and($existing->fresh()->source)->toBe('osm');
});

test('reconoce como el mismo un taller con igual nombre a menos de 100 metros', function () {
    $existing = Workshop::query()->create([
        'user_id' => null, 'name' => 'Talleres Huelva Motor', 'phone' => null,
        'lat' => 37.2540000, 'lng' => -7.2040000, 'is_verified' => true,
    ]);

    $path = osmJsonPath(json_encode(['elements' => [[
        'type' => 'node', 'id' => 52, 'lat' => 37.2545, 'lon' => -7.204,
        'tags' => ['shop' => 'car_repair', 'name' => 'Talleres Huelva Motor'],
    ]]]));

    $this->artisan('workshops:import-osm', ['file' => $path])
        ->expectsOutputToContain('Talleres creados: 0. Actualizados: 1. Reclamados sin tocar: 0. Descartados: 0.')
        ->assertExitCode(0);

    expect(Workshop::count())->toBe(1)
        ->and($existing->fresh()->source_id)->toBe('node/52');
});

test('no une talleres con el mismo nombre si cambian teléfono y están lejos, y respeta los reclamados', function () {
    $owner = User::factory()->create();
    $claimed = Workshop::query()->create([
        'user_id' => $owner->id, 'name' => 'Talleres Huelva Motor', 'phone' => '+34 959 123 456',
        'lat' => 37.2540000, 'lng' => -7.2040000, 'is_verified' => true,
    ]);

    $path = osmJsonPath(json_encode(['elements' => [
        [
            'type' => 'node', 'id' => 53, 'lat' => 37.2541, 'lon' => -7.2041,
            'tags' => ['shop' => 'car_repair', 'name' => 'Talleres Huelva Motor', 'phone' => '959123456'],
        ],
        [
            'type' => 'node', 'id' => 54, 'lat' => 37.60, 'lon' => -7.00,
            'tags' => ['shop' => 'car_repair', 'name' => 'Talleres Huelva Motor', 'phone' => '959000000'],
        ],
    ]]));

    $this->artisan('workshops:import-osm', ['file' => $path])
        ->expectsOutputToContain('Talleres creados: 1. Actualizados: 0. Reclamados sin tocar: 1. Descartados: 0.')
        ->assertExitCode(0);

    expect(Workshop::count())->toBe(2)
        ->and($claimed->fresh()->name)->toBe('Talleres Huelva Motor')
        ->and($claimed->fresh()->source_id)->toBeNull()
        ->and(Workshop::where('source_id', 'node/54')->exists())->toBeTrue();
});

test('no duplica dos elementos del mismo fichero que son el mismo taller', function () {
    $path = osmJsonPath(json_encode(['elements' => [
        ['type' => 'node', 'id' => 60, 'lat' => 37.20, 'lon' => -7.20, 'tags' => ['shop' => 'car_repair', 'name' => 'Taller Duplicado', 'phone' => '959111222']],
        ['type' => 'node', 'id' => 61, 'lat' => 37.30, 'lon' => -7.30, 'tags' => ['shop' => 'car_repair', 'name' => 'Taller Duplicado', 'phone' => '+34 959 111 222']],
    ]]));

    $this->artisan('workshops:import-osm', ['file' => $path])
        ->expectsOutputToContain('Talleres creados: 1. Actualizados: 1. Reclamados sin tocar: 0. Descartados: 0.')
        ->assertExitCode(0);

    expect(Workshop::count())->toBe(1);
});
