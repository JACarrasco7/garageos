<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

// --- Tema: Overpass y azul de acción; fuera Inter, Barlow y la paleta heritage ---

test('el tema usa Overpass en toda la app y el azul de acción como color principal', function () {
    $css = File::get(resource_path('css/app.css'));

    expect($css)
        ->toContain("--font-sans: 'Overpass'")
        ->toContain("--font-display: 'Overpass'")
        ->toContain('--primary: #005A9C;')
        ->not->toContain("font-family: 'Inter'")
        ->not->toContain("font-family: 'Barlow'")
        ->not->toContain('--heritage-')
        ->not->toContain('--car-');
});

test('el modo oscuro revisa los colores principales con contraste AA', function () {
    $css = File::get(resource_path('css/app.css'));
    preg_match('/\.dark\s*\{(.*?)\n\}/s', $css, $dark);

    expect($dark[1] ?? '')
        ->toContain('--primary:')
        ->toContain('--primary-foreground:')
        ->toContain('--link:')
        ->toContain('--itv: #FFD100')
        ->toContain('--itv-fg: #17212B');
});

test('quedan cargadas solo las fuentes de Overpass', function () {
    $fonts = collect(File::files(resource_path('fonts')))->map(fn ($file) => $file->getFilename());

    expect($fonts->filter(fn ($name) => str_starts_with($name, 'overpass-')))->toHaveCount(2)
        ->and($fonts->filter(fn ($name) => str_starts_with($name, 'inter-') || str_starts_with($name, 'barlow-')))->toHaveCount(0);
});

// --- Piezas comunes reutilizadas ---

test('las piezas comunes existen y se usan en las pantallas', function () {
    $header = File::get(resource_path('js/Components/WebHeader.vue'));
    $hero = File::get(resource_path('js/Components/VehicleHero.vue'));
    $show = File::get(resource_path('js/Pages/Vehicle/Show.vue'));
    $home = File::get(resource_path('js/Components/HomeSummary.vue'));
    $layout = File::get(resource_path('js/layouts/WebLayout.vue'));

    expect($header)->toContain('PageHeader')
        ->and($hero)->toContain('PageHeader')->toContain('KmGauge')->toContain('NoticeBar')->toContain('HistoryRow')->toContain('BigButton')
        ->and($show)->toContain('HistoryRow')
        ->and($home)->toContain('PageHeader')->toContain('KmGauge')->toContain('BigButton')
        ->and($layout)->toContain('MobileTabBar');
});

test('la cabecera azul noche tiene el título grande, la segunda línea y el enlace de arriba', function () {
    $header = File::get(resource_path('js/Components/PageHeader.vue'));
    $app = File::get(resource_path('js/Components/WebHeader.vue'));

    expect($header)
        ->toContain('rounded-b-[22px]')
        ->toContain('bg-night')
        ->toContain('text-[30px] font-extrabold')
        ->toContain('text-night-muted')
        ->toContain('text-night-link');

    expect($app)
        ->toContain('<h1')
        ->toContain('<slot name="header"')
        ->toContain('truncate');
});

test('la fila de historial separa con líneas y marca los km en azul', function () {
    $row = File::get(resource_path('js/Components/HistoryRow.vue'));

    expect($row)
        ->toContain('text-[17px] font-bold')
        ->toContain('text-[15px]')
        ->toContain('font-bold text-link')
        ->toContain('first:border-t-2 first:border-rule')
        ->toContain('border-rule-soft');
});

test('la paginación se unifica en un solo componente sin copias con v-html', function () {
    expect(File::get(resource_path('js/Components/PaginationNav.vue')))->toContain('aria-label="Páginas"');

    foreach (['Alerts/Index.vue', 'Quote/Index.vue', 'Workshop/Mine.vue', 'Marketplace/Transactions.vue'] as $page) {
        $source = File::get(resource_path('js/Pages/'.$page));

        expect($source)
            ->toContain('PaginationNav')
            ->not->toContain('v-html="link.label"');
    }
});

// --- Ficha del coche: 4 pestañas y direcciones antiguas redirigidas ---

test('la ficha del coche queda en cuatro pestañas sin perder nada', function () {
    $show = File::get(resource_path('js/Pages/Vehicle/Show.vue'));

    expect($show)
        ->toContain("label: 'Resumen'")
        ->toContain("label: 'Historial'")
        ->toContain("label: 'Avisos e ITV'")
        ->toContain("label: 'Compartir'")
        ->not->toContain("label: 'Ficha'")
        ->not->toContain("label: 'Plan'")
        ->toContain('<VehicleTechnicalSheet')
        ->toContain('<VehicleParts')
        ->toContain('<KmPanel')
        ->toContain('<MaintenancePlan')
        ->toContain('<VehicleItv')
        ->toContain('<VehicleAlerts')
        ->toContain('<VehicleIssues')
        ->toContain('<VehicleSharePanel')
        ->toContain('<TransferPanel');
});

test('las direcciones antiguas de pestaña siguen llevando a la nueva', function () {
    $show = File::get(resource_path('js/Pages/Vehicle/Show.vue'));

    expect($show)
        ->toContain("info: 'resumen'")
        ->toContain("maintenance: 'historial'")
        ->toContain("plan: 'historial'")
        ->toContain("km: 'resumen'")
        ->toContain("itv: 'avisos'")
        ->toContain("alerts: 'avisos'")
        ->toContain("issues: 'avisos'")
        ->toContain("share: 'compartir'")
        ->toContain("get('tab')");
});

test('en ordenador la ficha usa la misma cabecera azul noche que en móvil', function () {
    $hero = File::get(resource_path('js/Components/VehicleHero.vue'));

    expect($hero)
        ->not->toContain('lg:hidden')
        ->toContain('PageHeader')
        ->toContain('vehicles.edit');
});

// --- Inicio: coche principal con cuentakilómetros y el resto en lista corta ---

test('el inicio muestra el coche principal con cuentakilómetros, lo que toca y apuntar un trabajo', function () {
    $home = File::get(resource_path('js/Components/HomeSummary.vue'));

    expect($home)
        ->toContain('vehicles[0]')
        ->toContain('<KmGauge')
        ->toContain('Lo que toca ahora')
        ->toContain('Apuntar un trabajo')
        ->toContain('Tus otros coches')
        ->toContain("route('maintenance.create', primary.id)");
});

// --- Apuntar un trabajo: guardar a mano siempre visible y sin que lo tape el asistente ---

test('apuntar un trabajo guarda con una barra fija en móvil que no tapa el asistente', function () {
    $form = File::get(resource_path('js/Components/MaintenanceForm.vue'));
    $template = substr($form, strpos($form, '<template>'));
    $assistant = File::get(resource_path('js/Components/AiChatWidget.vue'));

    expect($form)
        ->toContain('sticky bottom-[4.5rem]')
        ->toContain('pr-20')
        ->and($assistant)->toContain('bottom-[5.5rem]');

    $typePosition = strpos($template, 'Qué se ha hecho');
    $datePosition = strpos($template, 'service_date');
    $kmPosition = strpos($template, 'km_at_service');
    $morePosition = strpos($template, ':aria-expanded="more"');

    expect($typePosition)->not->toBeFalse()
        ->and($datePosition)->toBeGreaterThan($typePosition)
        ->and($kmPosition)->toBeGreaterThan($typePosition)
        ->and($morePosition)->toBeGreaterThan($kmPosition);
});

// --- Barra inferior en móvil ---

test('la barra inferior de móvil tiene Inicio, Coches, Apuntar, Comunidad y Más', function () {
    $bar = File::get(resource_path('js/Components/MobileTabBar.vue'));

    expect($bar)
        ->toContain("label: 'Inicio'")
        ->toContain("label: 'Coches'")
        ->toContain("label: 'Apuntar'")
        ->toContain("label: 'Comunidad'")
        ->toContain('Más')
        ->toContain("route('dashboard')")
        ->toContain("route('vehicles.index')")
        ->toContain("route('maintenance.create'")
        ->toContain("route('community.index')")
        ->toContain('min-h-16')
        ->toContain('md:hidden');
});

// --- Barra lateral de ordenador con los colores aprobados ---

test('la barra lateral de ordenador usa los colores azul noche', function () {
    $sidebar = File::get(resource_path('js/Components/WebSidebar.vue'));
    $nav = explode('Footer / User', $sidebar)[0];

    expect($nav)
        ->toContain('hover:bg-sidebar-accent')
        ->toContain('text-sidebar-foreground')
        ->toContain('text-night-muted')
        ->not->toContain('hover:bg-muted');
});

// --- Atajo «Apuntar»: primer coche del usuario ---

test('la barra inferior apunta al primer coche activo del usuario y no al de otro', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $request = Request::create('/dashboard', 'GET');
    $request->setUserResolver(fn () => $user);
    expect((new HandleInertiaRequests)->share($request)['primaryVehicleId']())->toBeNull();

    $inactive = Vehicle::factory()->for(Garage::factory()->for($user))->create(['is_active' => false]);
    $active = Vehicle::factory()->for(Garage::factory()->for($user))->create(['is_active' => true]);
    Vehicle::factory()->for(Garage::factory()->for($other))->create(['is_active' => true]);

    expect($user->primaryVehicleId())->toBe($active->id)
        ->and($other->primaryVehicleId())->not->toBe($active->id);

    $inactive->update(['is_active' => true]);
    expect($user->primaryVehicleId())->toBe($inactive->id);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('primaryVehicleId', $inactive->id));
});

// --- Lista guardada para apuntar sin conexión ---

test('la lista sin conexión solo lleva los coches propios con id, nombre y matrícula', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $inactive = Vehicle::factory()->for(Garage::factory()->for($user))->create([
        'brand' => 'Seat', 'model' => 'León', 'plate' => '1111AAA', 'is_active' => false, 'vin' => 'VF1SECRETO',
    ]);
    $active = Vehicle::factory()->for(Garage::factory()->for($user))->create([
        'brand' => 'Audi', 'model' => 'A3', 'plate' => '2222BBB', 'is_active' => true,
    ]);
    Vehicle::factory()->for(Garage::factory()->for($other))->create(['brand' => 'Ford', 'model' => 'Fiesta', 'plate' => '3333CCC']);

    expect($user->offlineVehicles())->toBe([
        ['id' => $active->id, 'name' => 'Audi A3', 'plate' => '2222BBB'],
        ['id' => $inactive->id, 'name' => 'Seat León', 'plate' => '1111AAA'],
    ])->and(json_encode($user->offlineVehicles()))->not->toContain('VF1SECRETO');

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->missing('offlineVehicles')
            ->loadDeferredProps(fn ($reload) => $reload
                ->where('offlineVehicles', $user->offlineVehicles())));
});

test('la matrícula propia no sale en el HTML inicial y la lista sin conexión llega al cargarla', function () {
    $user = User::factory()->create();
    Vehicle::factory()->for(Garage::factory()->for($user))->create([
        'brand' => 'Seat', 'model' => 'León', 'plate' => '4444DDD',
    ]);

    $this->actingAs($user)->get(route('profile.edit'))
        ->assertOk()
        ->assertDontSee('4444DDD')
        ->assertInertia(fn ($page) => $page
            ->missing('offlineVehicles')
            ->loadDeferredProps(fn ($reload) => $reload
                ->where('offlineVehicles.0.plate', '4444DDD')));
});
