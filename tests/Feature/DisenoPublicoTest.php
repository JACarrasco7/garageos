<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Support\Facades\File;

test('G8 portada: la ficha de ejemplo calcula la ITV y el historial desde hoy', function () {
    $this->travelTo('2030-06-15 10:00:00');

    $this->get('/')->assertOk()->assertInertia(fn ($page) => $page
        ->where('exampleVehicle.itv_date', '2030-07-30')
        ->where('exampleVehicle.itv_days', 45)
        ->where('example.0.date', '2030-04-15')
        ->where('example.1.date', '2029-10-15')
        ->where('example.2.date', '2029-02-15'));
});

// --- G8 portada: ficha de ejemplo en marco de móvil y un solo botón ---

test('G8 portada: ficha de ejemplo con cuentakilómetros, ITV e historial dentro de un marco de móvil', function () {
    $vue = File::get(resource_path('js/Pages/Welcome.vue'));
    $home = File::get(base_path('app/Support/HomeContent.php'));
    $html = $this->get('/')->assertOk()->getContent();

    expect($vue)
        ->toContain('<PageHeader')
        ->toContain('<KmGauge')
        ->toContain('<NoticeBar')
        ->toContain('<HistoryRow')
        ->toContain('<BigButton')
        ->toContain('Añadir mi coche')
        ->toContain('Ejemplo')
        ->not->toContain('<Button')
        ->not->toContain('ServiceStamp');

    expect($home)->toContain('0000 XXX');

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('Añadir mi coche')->toContain('0000 XXX');
});

test('G8 portada: tres momentos claros y sin hablar de pagos ni inventar usuarios o reseñas', function () {
    $home = File::get(base_path('app/Support/HomeContent.php'));
    $vue = File::get(resource_path('js/Pages/Welcome.vue'));

    expect($home)
        ->toContain('Te avisa de la ITV')
        ->toContain('Guardas la factura con una foto')
        ->toContain('Enseñas el historial al vender');

    expect($vue)
        ->not->toMatch('/de pago|plan de pago|premium|suscrip/iu')
        ->not->toMatch('/usuarios registrados|reseñas de clientes|opiniones de usuarios/iu');
});

// --- G8 cabecera pública ---

test('G8 cabecera pública: azul noche, «Crear cuenta» visible en móvil y sin desbordes con sesión', function () {
    $layout = File::get(resource_path('js/layouts/PublicLayout.vue'));
    $blade = File::get(resource_path('views/initial/_header.blade.php'));

    expect($layout)
        ->toContain('bg-night')
        ->toContain('rounded-b-[22px]')
        ->toContain('flex-wrap')
        ->toContain('min-w-0')
        ->toContain('min-h-11')
        ->toContain('whitespace-nowrap')
        ->toContain("route('register')")
        ->toContain("route('dashboard')")
        ->not->toContain('hidden sm:inline-flex');

    expect($blade)
        ->toContain('bg-night')
        ->toContain('flex-wrap')
        ->toContain('min-h-11')
        ->toContain("route('register')")
        ->toContain("route('dashboard')");

    $this->get(route('community.index', [], false))->assertOk()->assertSee('Crear cuenta');
});

// --- G10 portada alineada con la cabecera ---

test('G10 portada: cabecera, pie y portada comparten el mismo contenedor centrado', function () {
    $css = File::get(resource_path('css/app.css'));

    expect($css)
        ->toContain('.page-wrap')
        ->toContain('mx-auto')
        ->toContain('max-w-6xl')
        ->toContain('px-4')
        ->toContain('md:px-8');

    foreach ([
        'js/layouts/PublicLayout.vue',
        'js/Pages/Welcome.vue',
        'views/initial/_header.blade.php',
        'views/initial/_footer.blade.php',
        'views/initial/welcome.blade.php',
    ] as $file) {
        expect(File::get(resource_path($file)))->toContain('page-wrap');
    }

    expect(File::get(resource_path('js/Pages/Welcome.vue')))
        ->not->toContain('gap-10 px-4 py-8')
        ->and(File::get(resource_path('views/initial/welcome.blade.php')))
        ->not->toContain('gap-10 px-4 py-8');
});

test('G10 portada: la ficha de ejemplo titula el historial antes de las filas', function () {
    $vue = File::get(resource_path('js/Pages/Welcome.vue'));
    $blade = File::get(resource_path('views/initial/welcome.blade.php'));

    expect($vue)
        ->toContain('Últimos trabajos')
        ->toContain('<HistoryRow');

    expect($blade)
        ->toContain('Últimos trabajos')
        ->toContain("@foreach (\$props['example'] as \$item)");
});

// --- G8 enlace del comprador ---

test('G8 enlace del comprador: mismo diseño con los permisos de siempre e invitación discreta al final', function () {
    $vue = File::get(resource_path('js/Pages/Vehicle/Public.vue'));

    expect($vue)
        ->toContain('<PageHeader')
        ->toContain('<KmGauge')
        ->toContain('<NoticeBar')
        ->toContain('<HistoryRow')
        ->toContain('historyShared')
        ->toContain('invoice_url')
        ->toContain("route('register')")
        ->not->toContain('v-html');
});

test('G8 enlace del comprador: sigue sin enseñar el bastidor ni la matrícula completa sin permiso', function () {
    $user = User::factory()->create();
    $garage = Garage::factory()->create(['user_id' => $user->id]);
    $vehicle = Vehicle::factory()->create([
        'garage_id' => $garage->id, 'plate' => '9876ZZZ', 'vin' => 'VIN1234567890', 'share_history' => true,
    ]);

    $this->get(route('public.vehicles.show', $vehicle->qr_token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Vehicle/Public')
            ->missing('vehicle.vin')
            ->where('vehicle.plate', fn (string $plate) => $plate !== '9876ZZZ' && str_contains($plate, '•')));
});

// --- G8 resto de páginas públicas ---

test('G8 legales, guías, login, registro y baja de correos usan la cabecera común y los botones grandes', function () {
    foreach (['Legal/Privacy.vue', 'Legal/Terms.vue'] as $page) {
        expect(File::get(resource_path('js/Pages/'.$page)))
            ->toContain('<template #title>')
            ->not->toContain('<h1');
    }

    foreach (['Auth/Login.vue', 'Auth/Register.vue', 'Auth/ForgotPassword.vue', 'Auth/ResetPassword.vue', 'Auth/ConfirmPassword.vue', 'Auth/VerifyEmail.vue'] as $page) {
        expect(File::get(resource_path('js/Pages/'.$page)))->toContain('BigButton');
    }

    expect(File::get(resource_path('js/Pages/Guides/Index.vue')))->toContain('BigButton')
        ->and(File::get(resource_path('js/Pages/Email/Unsubscribed.vue')))->toContain('BigButton');

    foreach (['js/layouts/PublicLayout.vue', 'js/layouts/auth/AuthCardLayout.vue'] as $layout) {
        expect(File::get(resource_path($layout)))
            ->toContain('bg-night')
            ->toContain('rounded-b-[22px]')
            ->toContain('text-night-fg');
    }
});

// --- G8 aviso de instalar la app ---

test('G8 el aviso de instalar la app va dentro del contenido y no tapa nada', function () {
    $layout = File::get(resource_path('js/layouts/WebLayout.vue'));
    $prompt = File::get(resource_path('js/Components/InstallAppPrompt.vue'));

    preg_match('/<WebMainContent>(.*?)<\/WebMainContent>/s', $layout, $main);

    expect($main[1] ?? '')->toContain('<InstallAppPrompt');
    expect($prompt)
        ->toContain('relative')
        ->not->toContain('fixed')
        ->not->toContain('absolute');
});
