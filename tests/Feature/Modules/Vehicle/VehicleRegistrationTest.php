<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Services\DocumentReaderInterface;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Services\VehicleDataLookup;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\getJson;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->payload = [
        'plate' => '1234ABC',
        'brand' => 'Citroën',
        'model' => 'Un modelo que no está en la lista',
        'year' => 1987,
        'fuel_type' => 'gasolina',
        'current_km' => 50000,
    ];
});

test('se puede dar de alta un modelo que no está en el catálogo', function () {
    actingAs($this->user)->post(route('vehicles.store'), $this->payload)->assertSessionHasNoErrors();

    expect(Vehicle::sole()->model)->toBe('Un modelo que no está en la lista');
});

test('el alta pide marca, modelo y año seguidos y no despliega la ficha técnica al elegir motor', function () {
    $form = file_get_contents(resource_path('js/Components/VehicleForm.vue'));
    $brandModel = file_get_contents(resource_path('js/Components/BrandModelFields.vue'));

    $brandPosition = strpos($form, '<BrandModelFields');
    $yearPosition = strpos($form, '<Label for="year">Año</Label>');
    $enginePosition = strpos($form, '¿Qué motor lleva?');

    expect($brandPosition)->not->toBeFalse()
        ->and($yearPosition)->toBeGreaterThan($brandPosition)
        ->and($enginePosition)->toBeGreaterThan($yearPosition)
        ->and($form)->toContain(':columns="3"');

    expect($brandModel)
        ->toContain('columns?: 2 | 3')
        ->toContain("columns === 3 ? 'sm:grid-cols-3' : 'sm:grid-cols-2'")
        ->toContain('<slot />');

    $applyEngine = substr($form, strpos($form, 'const applyEngine'));
    $applyEngine = substr($applyEngine, 0, strpos($applyEngine, 'const trackOrigin'));

    expect($applyEngine)
        ->toContain("form.data_origin[field] = 'catalogo'")
        ->not->toContain('showMore.value = true');
});

test('sin garaje se crea el suyo, y el segundo coche va al mismo', function () {
    Garage::factory()->create();

    actingAs($this->user)->post(route('vehicles.store'), $this->payload)->assertSessionHasNoErrors();
    actingAs($this->user)->post(route('vehicles.store'), [...$this->payload, 'plate' => '5678DEF'])->assertSessionHasNoErrors();

    expect($this->user->garages()->count())->toBe(1)
        ->and($this->user->garages()->first()->vehicles()->count())->toBe(2);
});

test('no se puede dar de alta un coche en el garaje de otro usuario', function () {
    $ajeno = Garage::factory()->create();

    actingAs($this->user)
        ->post(route('vehicles.store'), [...$this->payload, 'garage_id' => $ajeno->id])
        ->assertSessionHasErrors('garage_id');

    expect(Vehicle::count())->toBe(0);
});

test('no se puede mover un coche al garaje de otro usuario', function () {
    $garaje = Garage::factory()->create(['user_id' => $this->user->id]);
    $ajeno = Garage::factory()->create();
    $coche = Vehicle::factory()->create(['garage_id' => $garaje->id]);

    actingAs($this->user)
        ->put(route('vehicles.update', $coche), [...$this->payload, 'garage_id' => $ajeno->id])
        ->assertSessionHasErrors('garage_id');

    expect($coche->fresh()->garage_id)->toBe($garaje->id);
});

test('un usuario no puede editar el coche de otro', function () {
    $coche = Vehicle::factory()->create(['garage_id' => Garage::factory()->create()->id]);
    $propio = Garage::factory()->create(['user_id' => $this->user->id]);

    actingAs($this->user)
        ->put(route('vehicles.update', $coche), [...$this->payload, 'garage_id' => $propio->id])
        ->assertForbidden();
});

test('la ficha técnica se guarda al crear y al editar', function () {
    actingAs($this->user)
        ->post(route('vehicles.store'), [...$this->payload, 'power_hp' => 150, 'transmission' => 'manual', 'doors' => ''])
        ->assertSessionHasNoErrors();

    $coche = Vehicle::sole();
    expect($coche->specs->power_hp)->toBe(150)->and($coche->specs->transmission)->toBe('manual');

    actingAs($this->user)
        ->put(route('vehicles.update', $coche), [...$this->payload, 'garage_id' => $coche->garage_id, 'power_hp' => 160, 'transmission' => ''])
        ->assertSessionHasNoErrors();

    expect($coche->specs()->count())->toBe(1)
        ->and($coche->specs()->first()->power_hp)->toBe(160)
        ->and($coche->specs()->first()->transmission)->toBeNull();
});

test('al editar el coche los errores de la ficha técnica salen en español', function () {
    actingAs($this->user)->post(route('vehicles.store'), $this->payload)->assertSessionHasNoErrors();
    $coche = Vehicle::sole();

    actingAs($this->user)
        ->put(route('vehicles.update', $coche), [
            ...$this->payload,
            'garage_id' => $coche->garage_id,
            'power_hp' => 4000,
            'doors' => 9,
            'emissions_co2' => 600,
            'official_consumption' => 60,
        ])
        ->assertSessionHasErrors([
            'specs.power_hp' => 'La potencia no puede ser mayor que 3000.',
            'specs.doors' => 'El número de puertas no puede ser mayor que 6.',
            'emissions_co2' => 'Las emisiones de CO₂ no pueden superar 500 g/km.',
            'official_consumption' => 'El consumo oficial no puede superar 50 l/100 km.',
        ]);
});

test('la foto del alta queda guardada como principal', function () {
    Storage::fake('public');

    actingAs($this->user)
        ->post(route('vehicles.store'), [...$this->payload, 'photo' => UploadedFile::fake()->image('coche.jpg', 40, 30)])
        ->assertSessionHasNoErrors();

    $foto = Vehicle::sole()->photos()->sole();
    expect($foto->category)->toBe('principal');
    Storage::disk('public')->assertExists($foto->file_path);
    expect($foto->url)->toContain('/storage/'.$foto->file_path);
});

test('la foto del alta rechaza formatos no permitidos y las que pasan de 20 MB', function () {
    Storage::fake('public');

    actingAs($this->user)
        ->post(route('vehicles.store'), [...$this->payload, 'photo' => UploadedFile::fake()->image('coche.gif')])
        ->assertSessionHasErrors('photo');

    actingAs($this->user)
        ->post(route('vehicles.store'), [...$this->payload, 'photo' => UploadedFile::fake()->image('coche.jpg')->size(20481)])
        ->assertSessionHasErrors('photo');

    expect(Vehicle::count())->toBe(0);
});

test('un combustible que la base de datos no admite da un error claro', function () {
    actingAs($this->user)
        ->post(route('vehicles.store'), [...$this->payload, 'fuel_type' => 'otro'])
        ->assertSessionHasErrors('fuel_type');
});

test('el alta de coche rechaza más de 9.999.999 kilómetros con un aviso en plural', function () {
    actingAs($this->user)
        ->post(route('vehicles.store'), [...$this->payload, 'current_km' => 10000000])
        ->assertSessionHasErrors(['current_km' => 'Los kilómetros no pueden pasar de 9.999.999.']);
});

test('el alta de coche valida matrícula y bastidor antes de abrir el diálogo de confirmación', function () {
    $form = File::get(resource_path('js/Components/VehicleForm.vue'));
    $submit = explode('const submit = () => {', $form, 2)[1] ?? '';

    expect($submit)
        ->toContain("form.clearErrors('plate', 'vin')")
        ->toContain('const plateError = plateFormatError(form.plate)')
        ->toContain('const vinError = vinFormatError(form.vin)')
        ->toContain("form.setError('plate', plateError)")
        ->toContain("form.setError('vin', vinError)")
        ->toContain('if (plateError || vinError) return');

    $guard = strpos($submit, 'if (plateError || vinError) return');
    $dialog = strpos($submit, 'confirming.value = true');

    expect($guard)->not->toBeFalse()
        ->and($dialog)->not->toBeFalse()
        ->and($guard)->toBeLessThan($dialog)
        ->and($form)->toContain('watch(() => form.data()[field], () => form.clearErrors(field');

    $source = File::get(resource_path('js/lib/vehicle.ts'));

    expect($source)
        ->toContain("'La matrícula no tiene un formato válido.'")
        ->toContain("'El bastidor debe tener 17 caracteres y no puede llevar I, O ni Q.'");
});

test('todas las marcas del catálogo tienen modelos', function () {
    $marcas = getJson('/api/vehicles/brands')->assertOk()->json('*.name');

    expect($marcas)->toContain('Citroën', 'Fiat', 'Cupra', 'Tesla');

    foreach ($marcas as $marca) {
        expect(getJson('/api/vehicles/models/'.rawurlencode($marca))->assertOk()->json())->not->toBeEmpty($marca);
    }
});

test('los modelos se encuentran sin importar mayúsculas ni acentos, y son texto', function () {
    expect(getJson('/api/vehicles/models/CITROEN')->json('*.name'))->toContain('C3', 'Xsara')
        ->and(getJson('/api/vehicles/models/peugeot')->json('*.name'))->toContain('206', '308')
        ->and(getJson('/api/vehicles/models/MarcaInventada')->assertOk()->json())->toBe([]);
});

test('al editar se conservan las fechas y la matrícula se guarda siempre igual', function () {
    actingAs($this->user)->post(route('vehicles.store'), [
        ...$this->payload, 'plate' => '1234 abc', 'registration_date' => '2017-05-12', 'purchase_price' => 9000,
    ])->assertSessionHasNoErrors();
    $vehicle = Vehicle::sole();
    expect($vehicle->plate)->toBe('1234ABC');

    $this->get(route('vehicles.edit', $vehicle))->assertInertia(fn ($page) => $page->where('vehicle.registration_date', '2017-05-12'));
    $this->put(route('vehicles.update', $vehicle), [
        ...$this->payload, 'garage_id' => $vehicle->garage_id, 'registration_date' => '2017-05-12', 'eco_label' => 'C', 'power_hp' => 150,
    ])->assertSessionHasNoErrors();

    expect($vehicle->fresh())->registration_date->toDateString()->toBe('2017-05-12')->eco_label->toBe('C')->specs->power_hp->toBe(150);
});

test('las pantallas de alta abren y la dirección antigua lleva a la nueva', function () {
    actingAs($this->user)->get(route('vehicles.create'))->assertOk();
    $this->get('/m/vehicles/create')->assertRedirect('/dashboard');
    $this->get('/m/vehicles/7')->assertRedirect('/vehicles/7');
    $this->get('/m/dashboard')->assertRedirect('/dashboard');
    $this->get('/vehicles/wizard')->assertRedirect('/vehicles/create');
});

test('no se repite la matrícula entre los coches del mismo usuario', function () {
    actingAs($this->user)->post(route('vehicles.store'), $this->payload)->assertSessionHasNoErrors();

    actingAs($this->user)
        ->post(route('vehicles.store'), [...$this->payload, 'plate' => '1234-abc'])
        ->assertSessionHasErrors(['plate' => 'Ya tienes un coche con esa matrícula.']);

    expect(Vehicle::count())->toBe(1);
});

test('otro usuario sí puede tener un coche con la misma matrícula', function () {
    $otro = User::factory()->create();

    actingAs($this->user)->post(route('vehicles.store'), $this->payload)->assertSessionHasNoErrors();
    actingAs($otro)->post(route('vehicles.store'), [...$this->payload, 'plate' => '1234 abc'])->assertSessionHasNoErrors();

    expect(Vehicle::count())->toBe(2);
});

test('al editar se conserva la propia matrícula, pero no se puede poner la de otro coche', function () {
    actingAs($this->user)->post(route('vehicles.store'), $this->payload)->assertSessionHasNoErrors();
    $coche = Vehicle::sole();
    actingAs($this->user)->post(route('vehicles.store'), [...$this->payload, 'plate' => '5678DEF'])->assertSessionHasNoErrors();

    actingAs($this->user)
        ->put(route('vehicles.update', $coche), [...$this->payload, 'garage_id' => $coche->garage_id, 'brand' => 'Seat'])
        ->assertSessionHasNoErrors();
    expect($coche->fresh()->brand)->toBe('Seat');

    actingAs($this->user)
        ->put(route('vehicles.update', $coche), [...$this->payload, 'garage_id' => $coche->garage_id, 'plate' => '5678 def'])
        ->assertSessionHasErrors(['plate' => 'Ya tienes un coche con esa matrícula.']);

    expect($coche->fresh()->plate)->toBe('1234ABC');
});

test('si ya había matrículas repetidas, se pueden seguir editando los demás campos', function () {
    $garaje = Garage::factory()->create(['user_id' => $this->user->id]);
    $coche = Vehicle::factory()->create(['garage_id' => $garaje->id, 'plate' => '1234ABC']);
    Vehicle::factory()->create(['garage_id' => $garaje->id, 'plate' => '1234ABC']);

    actingAs($this->user)
        ->put(route('vehicles.update', $coche), [...$this->payload, 'garage_id' => $garaje->id, 'plate' => '1234-abc', 'brand' => 'Seat'])
        ->assertSessionHasNoErrors();

    expect($coche->fresh()->brand)->toBe('Seat');
});

test('el bastidor es opcional, pero si se rellena son 17 caracteres sin I, O ni Q y se guarda en mayúsculas', function () {
    actingAs($this->user)
        ->post(route('vehicles.store'), [...$this->payload, 'vin' => 'wvwzzz1kzaw000001'])
        ->assertSessionHasNoErrors();

    expect(Vehicle::sole()->vin)->toBe('WVWZZZ1KZAW000001');

    actingAs($this->user)
        ->post(route('vehicles.store'), [...$this->payload, 'plate' => '5678DEF', 'vin' => 'WVWZZZ1KZAW00000I'])
        ->assertSessionHasErrors(['vin' => 'El bastidor debe tener 17 caracteres y no puede llevar I, O ni Q.']);

    actingAs($this->user)
        ->post(route('vehicles.store'), [...$this->payload, 'plate' => '5678DEF', 'vin' => 'WVWZZZ1KZAW00000O'])
        ->assertSessionHasErrors('vin');

    actingAs($this->user)
        ->post(route('vehicles.store'), [...$this->payload, 'plate' => '5678DEF', 'vin' => 'WVWZZZ1KZ'])
        ->assertSessionHasErrors('vin');

    actingAs($this->user)
        ->post(route('vehicles.store'), [...$this->payload, 'plate' => '5678DEF', 'vin' => 'WVWZZZ1KZAW000001'])
        ->assertSessionHasErrors(['vin' => 'Este número de bastidor ya está registrado.']);

    expect(Vehicle::count())->toBe(1);
});

test('al editar el bastidor no choca consigo mismo pero sí con el de otro coche', function () {
    actingAs($this->user)
        ->post(route('vehicles.store'), [...$this->payload, 'vin' => 'WVWZZZ1KZAW000001'])
        ->assertSessionHasNoErrors();
    $coche = Vehicle::sole();

    actingAs($this->user)
        ->put(route('vehicles.update', $coche), [
            ...$this->payload, 'garage_id' => $coche->garage_id, 'vin' => 'WVWZZZ1KZAW000001', 'brand' => 'Seat',
        ])
        ->assertSessionHasNoErrors();

    actingAs($this->user)
        ->post(route('vehicles.store'), [...$this->payload, 'plate' => '5678DEF', 'vin' => 'WVWZZZ1KZAW000002'])
        ->assertSessionHasNoErrors();

    $otro = Vehicle::where('plate', '5678DEF')->sole();

    actingAs($this->user)
        ->put(route('vehicles.update', $otro), [
            ...$this->payload, 'garage_id' => $otro->garage_id, 'plate' => '5678DEF', 'vin' => 'WVWZZZ1KZAW000001',
        ])
        ->assertSessionHasErrors(['vin' => 'Este número de bastidor ya está registrado.']);
});

test('el botón de rellenar datos solo se enseña si hay proveedor configurado', function () {
    actingAs($this->user)->get(route('vehicles.create'))
        ->assertInertia(fn ($page) => $page->where('lookupEnabled', false));

    $this->app->instance(VehicleDataLookup::class, new class implements VehicleDataLookup
    {
        public function lookup(?string $plate, ?string $vin): ?array
        {
            return null;
        }
    });

    actingAs($this->user)->get(route('vehicles.create'))
        ->assertInertia(fn ($page) => $page->where('lookupEnabled', true));
});

test('el alta pide marca, año y modelo en ese orden, con matrícula y bastidor arriba', function () {
    $form = file_get_contents(resource_path('js/Components/VehicleForm.vue'));
    $brandModel = file_get_contents(resource_path('js/Components/BrandModelFields.vue'));

    $platePosition = strpos($form, 'id="plate"');
    $vinPosition = strpos($form, 'id="vin"');
    $brandPosition = strpos($form, '<BrandModelFields');
    $yearPosition = strpos($form, '<Label for="year">Año</Label>');
    $enginePosition = strpos($form, '¿Qué motor lleva?');

    expect($platePosition)->not->toBeFalse()
        ->and($vinPosition)->toBeGreaterThan($platePosition)
        ->and($brandPosition)->toBeGreaterThan($vinPosition)
        ->and($yearPosition)->toBeGreaterThan($brandPosition)
        ->and($enginePosition)->toBeGreaterThan($yearPosition)
        ->and($form)->toContain('Rellenar datos')
        ->and($form)->toContain('v-if="lookupEnabled"');

    $brandPositionInFields = strpos($brandModel, ':for="brandInputId"');
    $yearSlotPosition = strpos($brandModel, '<slot name="middle" />');
    $modelPositionInFields = strpos($brandModel, ':for="modelInputId"');

    expect($yearSlotPosition)->toBeGreaterThan($brandPositionInFields)
        ->and($modelPositionInFields)->toBeGreaterThan($yearSlotPosition);
});

test('el alta manual usa un asistente de tres pasos con atrás, siguiente y saltar', function () {
    $form = file_get_contents(resource_path('js/Components/VehicleForm.vue'));

    expect($form)
        ->toContain('Paso {{ wizardStep + 1 }} de 3')
        ->toContain('>Atrás</Button>')
        ->toContain('>Siguiente</Button>')
        ->toContain('>Saltar</Button>')
        ->toContain("title: 'Motor'")
        ->toContain("title: 'Ficha'")
        ->toContain("title: 'Papeles'")
        ->toContain('openWizard(0)')
        ->toContain('focusWizard')
        ->toContain('fieldSteps');
});

test('sin lector de ficha el alta no ofrece la foto y empieza por matrícula o a mano', function () {
    $this->mock(DocumentReaderInterface::class, function ($mock) {
        $mock->shouldReceive('available')->andReturn(false);
    });

    actingAs($this->user)->get(route('vehicles.create'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Vehicle/Create')
            ->where('documentReaderAvailable', false)
            ->where('lookupEnabled', false));

    $create = file_get_contents(resource_path('js/Pages/Vehicle/Create.vue'));

    expect($create)
        ->toContain("props.documentReaderAvailable ? 'foto' : props.lookupEnabled ? 'buscar' : 'mano'")
        ->toContain('...(props.documentReaderAvailable')
        ->toContain("v-if=\"mode === 'foto' && documentReaderAvailable\"")
        ->not->toContain('v-if="!documentReaderAvailable"');
});
