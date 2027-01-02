<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

// --- S11: cabecera publica a 360 px y «Crear cuenta» visible en movil ---

test('S11: la cabecera publica envuelve en movil y ensena Crear cuenta sin sesion', function () {
    $layout = File::get(resource_path('js/layouts/PublicLayout.vue'));
    $blade = File::get(resource_path('views/initial/_header.blade.php'));

    expect($layout)
        ->toContain('flex-wrap')
        ->toContain("route('register')")
        ->toContain('min-h-11')
        ->not->toContain('hidden sm:inline-flex');

    expect($blade)
        ->toContain('flex-wrap')
        ->toContain("route('register')")
        ->not->toContain('sm:inline-flex');

    $this->get(route('community.index', [], false))->assertOk()->assertSee('Crear cuenta');
});

// --- S12: un solo h1 por pantalla, puesto desde la cabecera comun ---

test('S12: la cabecera comun del inicio de sesion pinta el h1 con el titulo de la pagina', function () {
    $header = File::get(resource_path('js/Components/WebHeader.vue'));

    expect($header)
        ->toContain('<h1')
        ->toContain('<slot name="header"')
        ->toContain('min-w-0')
        ->toContain('truncate');
});

test('S12: las paginas de sesion no repiten h1 en su plantilla', function () {
    $offenders = collect(File::allFiles(resource_path('js/Pages')))
        ->filter(fn ($file) => $file->getExtension() === 'vue')
        ->filter(fn ($file) => str_contains($file->getContents(), 'WebLayout'))
        ->filter(fn ($file) => preg_match('/<h1\b/', $file->getContents()))
        ->map(fn ($file) => $file->getRelativePathname())
        ->values()
        ->all();

    expect($offenders)->toBe([]);
});

test('S12: cada pantalla fuera de WebLayout tiene exactamente un h1', function () {
    $offenders = collect(File::allFiles(resource_path('js/Pages')))
        ->filter(fn ($file) => $file->getExtension() === 'vue')
        ->reject(fn ($file) => str_contains($file->getContents(), 'WebLayout'))
        ->reject(fn ($file) => str_contains($file->getRelativePathname(), 'Partials'))
        ->reject(function ($file) {
            $contents = $file->getContents();
            $h1 = preg_match_all('/<h1\b/', $contents);
            $renderedTitle = str_contains($contents, 'PublicLayout') && str_contains($contents, '#title');

            return $h1 + ($renderedTitle ? 1 : 0) === 1;
        })
        ->map(fn ($file) => $file->getRelativePathname())
        ->values()
        ->all();

    expect($offenders)->toBe([]);
});

// --- F3: en el movil, foto y Editar arriba ---

test('F3: la ficha del coche ensena la foto arriba y tiene Editar a mano', function () {
    $hero = File::get(resource_path('js/Components/VehicleHero.vue'));

    expect($hero)
        ->toContain('coverUrl')
        ->toContain('vehicles.photos.index')
        ->toContain('vehicles.edit')
        ->toContain('object-cover')
        ->toContain('Editar');

    expect(File::get(resource_path('js/Pages/Vehicle/Show.vue')))
        ->toContain(':cover-url="props.cover"');
});

// --- F19: la portada no dice que facturas o PDF sean de pago ---

test('F19: la portada no presenta facturas ni PDF como de pago', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)
        ->not->toMatch('/facturas?.{0,60}(de pago|plan de pago|premium|suscrip)/iu')
        ->not->toMatch('/PDF.{0,60}(de pago|plan de pago|premium|suscrip)/iu');

    expect(File::get(base_path('app/Support/HomeContent.php')))
        ->not->toMatch('/de pago|plan de pago|premium|suscrip/iu');
});

// --- S17: tablas de solicitudes de importacion en movil ---

test('S17: las solicitudes de importacion se listan sin tablas anchas en movil', function () {
    foreach (['VehicleImport/Requests/Index.vue', 'VehicleImport/Offers/Index.vue'] as $page) {
        $source = File::get(resource_path('js/Pages/'.$page));

        expect($source)
            ->not->toContain('<Table')
            ->toContain('flex-wrap')
            ->toContain('min-w-0')
            ->toContain('sm:flex-row');
    }

    expect(File::get(resource_path('js/Pages/VehicleImport/Requests/Show.vue')))
        ->toContain('grid-cols-1')
        ->toContain('sm:grid-cols-2');
});

test('menu: con Mercado apagado la ficha del coche no ofrece ponerlo a la venta', function () {
    $show = File::get(resource_path('js/Pages/Vehicle/Show.vue'));

    expect(config('features.market_enabled'))->toBeFalse()
        ->and($show)->toContain('menu.marketEnabled')
        ->and($show)->toMatch('/v-if="menu\.marketEnabled"[^>]*>[\s\S]{0,200}marketplace\.create/');
});

// --- Menu: opciones de configuracion apagadas por defecto ---

test('menu: Mercado, Importar y Proveedores estan apagados por defecto', function () {
    expect(config('features.market_enabled'))->toBeFalse()
        ->and(config('features.import_enabled'))->toBeFalse()
        ->and(config('features.providers_enabled'))->toBeFalse();
});

test('menu: la cabecera y el pie publicos enlazan a Talleres y Guias y esconden Mercado con la opcion apagada', function () {
    $public = File::get(resource_path('js/layouts/PublicLayout.vue'));
    $header = File::get(resource_path('views/initial/_header.blade.php'));
    $footer = File::get(resource_path('views/initial/_footer.blade.php'));

    expect($public)
        ->toContain('menu.marketEnabled')
        ->toContain("route('workshops.public')")
        ->toContain("route('guides.index')");

    expect($header)
        ->toContain("config('features.market_enabled')")
        ->toContain("route('workshops.public')")
        ->toContain("route('guides.index')");

    expect($footer)
        ->toContain("route('workshops.public')")
        ->toContain("route('guides.index')");

    $home = $this->get('/')->assertOk();
    $home->assertSee(route('workshops.public'), false)
        ->assertSee(route('guides.index'), false)
        ->assertDontSee(route('marketplace.index'), false)
        ->assertDontSee(route('imports.index'), false)
        ->assertDontSee(route('providers.index'), false);
});

test('menu: el lateral y el menu movil enlazan a Talleres y Guias y conservan el codigo aparcado', function () {
    $sidebar = File::get(resource_path('js/Components/WebSidebar.vue'));

    expect($sidebar)
        ->toContain('filterNavItems')
        ->toContain('page.props.menu')
        ->toContain("route: 'workshops.public'")
        ->toContain("route: 'guides.index'")
        ->toContain("route: 'marketplace.index'")
        ->toContain("route: 'imports.index'")
        ->toContain("route: 'providers.index'");

    expect(File::get(resource_path('js/layouts/WebLayout.vue')))
        ->toContain('<WebSidebar :collapsed="!sidebarOpen"')
        ->toContain('<WebSidebar :collapsed="false"');
});

test('menu: las rutas aparcadas siguen existiendo y protegidas', function () {
    expect(route('marketplace.index', [], false))->toBe('/marketplace')
        ->and(route('imports.index', [], false))->toBe('/imports')
        ->and(route('providers.index', [], false))->toBe('/providers');

    $this->get('/marketplace')->assertRedirect();
    $this->get('/imports')->assertRedirect();
    $this->get('/providers/create')->assertRedirect();
});

test('menu: la configuracion se comparte con la sesion', function () {
    $user = User::factory()->create();
    $request = Request::create('/dashboard', 'GET');
    $request->setUserResolver(fn () => $user);

    $shared = (new HandleInertiaRequests)->share($request);

    expect($shared['menu'])->toBe([
        'marketEnabled' => false,
        'importEnabled' => false,
        'providersEnabled' => false,
    ]);
});

// --- Aviso de instalar la app: solo con sesion y con un coche, sin tapar contenido ---

test('el aviso de instalar solo sale con sesion y con un coche, y no tapa contenido', function () {
    $prompt = File::get(resource_path('js/Components/InstallAppPrompt.vue'));
    $layout = File::get(resource_path('js/layouts/WebLayout.vue'));
    $public = File::get(resource_path('js/layouts/PublicLayout.vue'));

    expect($prompt)
        ->toContain('showInstallPrompt && canShowInstallPrompt')
        ->toContain('page.props.auth?.user')
        ->toContain('page.props.hasVehicles')
        ->toContain('relative')
        ->not->toContain('fixed');

    expect($layout)->toContain('<InstallAppPrompt');
    expect($public)->not->toContain('InstallAppPrompt');

    $user = User::factory()->create();
    $request = Request::create('/dashboard', 'GET');
    $request->setUserResolver(fn () => $user);
    $shared = (new HandleInertiaRequests)->share($request);

    expect($shared['hasVehicles']())->toBeFalse();

    Vehicle::factory()->for(Garage::factory()->for($user))->create();

    expect($shared['hasVehicles']())->toBeTrue();
});

// --- Estados vacios: EmptyState en las pantallas vacias y sin componentes huerfanos ---

test('los atributos de lang/es van en singular para concertar con los avisos de validacion', function () {
    $labels = (require lang_path('es/validation.php'))['attributes'];
    $plural = array_filter($labels, fn (string $label) => str_starts_with($label, 'los ') || str_starts_with($label, 'las '));

    expect($plural)->toBe([]);

    $validator = validator(
        ['current_km' => 10000000, 'km' => 'mucho'],
        ['current_km' => ['integer', 'max:9999999'], 'km' => ['numeric']],
        [],
        ['current_km' => $labels['current_km'], 'km' => $labels['km']],
    );

    $messages = $validator->errors()->messages();

    expect($messages['current_km'])->toContain('El kilometraje no puede ser mayor que 9999999.')
        ->and($messages['km'][0])->toBe('El kilometraje tiene que ser un número.');
});

test('la ficha del coche dice Ver el trabajo cuando solo hay uno', function () {
    expect(File::get(resource_path('js/Components/VehicleHero.vue')))
        ->toContain('{{ historyLinkLabel(maintenanceTotal) }}')
        ->not->toContain('Ver los {{ maintenanceTotal }} trabajos');
});

test('EmptyState se usa en las pantallas vacias', function () {
    $pages = collect(['Vehicle/Index.vue', 'Alerts/Index.vue', 'Garage/Index.vue', 'Messaging/Index.vue', 'Quote/Index.vue', 'Providers/Index.vue', 'Documents/Index.vue', 'Expenses/Index.vue', 'Maintenance/Index.vue']);
    $using = $pages->filter(fn (string $page) => str_contains(File::get(resource_path('js/Pages/'.$page)), 'EmptyState'));

    expect($using->count())->toBe($pages->count());
});

test('ningun withDefaults usa un componente importado como valor por defecto', function () {
    // Un valor por defecto que es funcion se llama como fabrica: `icon: Car` revienta
    // al pintar el componente; tiene que ir como `icon: () => Car`.
    $defaultsCalls = function (string $source): array {
        $calls = [];
        $offset = 0;

        while (($start = strpos($source, 'withDefaults(', $offset)) !== false) {
            $depth = 0;
            $length = strlen($source);

            for ($i = $start + strlen('withDefaults'); $i < $length; $i++) {
                if ($source[$i] === '(') {
                    $depth++;
                } elseif ($source[$i] === ')') {
                    $depth--;

                    if ($depth === 0) {
                        break;
                    }
                }
            }

            $calls[] = substr($source, $start, $i - $start + 1);
            $offset = $i + 1;
        }

        return $calls;
    };

    $defaultsObject = function (string $call): string {
        $depth = 0;
        $lastTopComma = null;
        $length = strlen($call);

        for ($i = 0; $i < $length; $i++) {
            $char = $call[$i];

            if (in_array($char, ['(', '[', '{'], true)) {
                $depth++;
            } elseif (in_array($char, [')', ']', '}'], true)) {
                $depth--;
            } elseif ($char === ',' && $depth === 1) {
                $lastTopComma = $i;
            }
        }

        return $lastTopComma === null ? $call : substr($call, $lastTopComma + 1);
    };

    $offenders = [];

    foreach (File::allFiles(resource_path('js')) as $file) {
        if ($file->getExtension() !== 'vue') {
            continue;
        }

        $source = $file->getContents();
        $imports = [];

        preg_match_all('/^\s*import\s+(?!type\b)([^;]+?)\s+from\s+[\'"]/m', $source, $matches);

        foreach ($matches[1] as $clause) {
            $clause = preg_replace('/\b[A-Za-z_$][\w$]*\s+as\s+/', '', $clause);
            preg_match_all('/\b([A-Z][A-Za-z0-9_]*)\b/', $clause, $names);
            $imports = [...$imports, ...$names[0]];
        }

        $imports = array_unique($imports);

        foreach ($defaultsCalls($source) as $call) {
            $object = $defaultsObject($call);
            preg_match_all('/(?:^|[,{\s])[\'"]?\w+[\'"]?\s*:\s*([A-Z][A-Za-z0-9_]*)\s*(?=[,}])/m', $object, $defaults);

            foreach ($defaults[1] as $value) {
                if (in_array($value, $imports, true)) {
                    $offenders[] = $file->getRelativePathname().': '.$value;
                }
            }
        }
    }

    expect($offenders)->toBe([]);
});

test('no quedan componentes sin ningun uso', function () {
    $sources = collect(File::allFiles(resource_path('js')))
        ->filter(fn ($file) => in_array($file->getExtension(), ['vue', 'ts'], true))
        ->map(fn ($file) => $file->getContents());

    $orphans = collect(File::allFiles(resource_path('js/Components')))
        ->filter(fn ($file) => $file->getExtension() === 'vue')
        ->reject(fn ($file) => str_contains(str_replace('\\', '/', $file->getRelativePathname()), 'ui/'))
        ->reject(fn ($file) => $sources->contains(fn ($contents) => str_contains($contents, $file->getFilenameWithoutExtension().'.vue')))
        ->map(fn ($file) => $file->getRelativePathname())
        ->values()
        ->all();

    expect($orphans)->toBe([]);
});
