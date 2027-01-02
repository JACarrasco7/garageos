<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use App\Support\ZiggyRoutes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Models\Role;
use Tighten\Ziggy\BladeRouteGenerator;
use Tighten\Ziggy\Ziggy;

function inertiaVersionFor(string $group): string
{
    $guest = (string) app(HandleInertiaRequests::class)->version(request());

    return explode('|', $guest)[0].'|'.$group;
}

function ziggyRouteNamesFor(string $group): array
{
    return array_keys((new Ziggy($group))->toArray()['routes']);
}

/** @return array<int, string> */
function jsDependencyFiles(array $pages): array
{
    $js = resource_path('js');
    $seen = [];
    $walk = function (string $file) use (&$walk, &$seen, $js): void {
        if (isset($seen[$file]) || ! is_file($file)) {
            return;
        }

        $seen[$file] = true;
        preg_match_all('/(?:import\s[^;]*?from\s*[\'"]([^\'"]+)[\'"]|import\(\s*[\'"]([^\'"]+)[\'"]\s*\))/', File::get($file), $matches);

        foreach ($matches[1] as $index => $spec) {
            $spec = $spec !== '' ? $spec : ($matches[2][$index] ?? '');
            if (str_starts_with($spec, '@/')) {
                $base = $js.'/'.substr($spec, 2);
            } elseif (str_starts_with($spec, './') || str_starts_with($spec, '../')) {
                $base = dirname($file).'/'.$spec;
            } else {
                continue;
            }

            foreach ([$base, "{$base}.ts", "{$base}.js", "{$base}.vue", "{$base}/index.ts", "{$base}/index.js"] as $candidate) {
                if (is_file($candidate)) {
                    $walk($candidate);
                    break;
                }
            }
        }
    };

    foreach ($pages as $page) {
        $walk($js.'/Pages/'.$page);
    }

    return array_keys($seen);
}

/** @return array<int, string> */
function routeNamesInJs(array $files): array
{
    $names = [];

    foreach ($files as $file) {
        preg_match_all('/route\(\s*[\'"`]([a-z][\w.-]*)[\'"`]/', File::get($file), $matches);
        $names = [...$names, ...$matches[1]];
    }

    return array_values(array_unique($names));
}

test('ninguna pantalla pública o de acceso usa una ruta que falte sin sesión', function () {
    $guest = ziggyRouteNamesFor('guest');
    $publicPages = [
        'Welcome.vue', 'Legal/Privacy.vue', 'Legal/Terms.vue', 'Help/Index.vue',
        'Auth/Login.vue', 'Auth/Register.vue', 'Auth/ForgotPassword.vue', 'Auth/ResetPassword.vue',
        'Community/Index.vue', 'Community/Show.vue', 'Guides/Index.vue', 'Guides/Show.vue',
        'Models/Show.vue', 'Workshop/Index.vue', 'Workshop/Show.vue', 'Workshop/QuickAccess.vue',
        'Vehicle/Public.vue', 'Providers/Index.vue', 'Providers/Show.vue', 'Trips/RouteShow.vue',
        'VehicleImport/Public/Portfolio.vue', 'Email/Unsubscribed.vue',
    ];

    $missing = array_values(array_diff(routeNamesInJs(jsDependencyFiles($publicPages)), $guest));

    expect($missing)->toBe([])
        ->and($guest)->toContain(
            'dashboard', 'vehicles.index', 'quotes.index', 'alerts.index', 'community.activity',
            'club.index', 'trips.meetups.index', 'help.index', 'profile.edit', 'logout',
            'maintenance.create', 'vehicles.create', 'login', 'register', 'home', 'privacy', 'terms',
        );
});

test('todas las rutas que usan las pantallas están en el grupo que les toca', function () {
    $allFiles = collect(File::allFiles(resource_path('js')))
        ->filter(fn ($file) => in_array($file->getExtension(), ['vue', 'ts', 'js'], true))
        ->map->getPathname()
        ->values()
        ->all();

    $used = routeNamesInJs($allFiles);
    $guest = ziggyRouteNamesFor('guest');
    $auth = ziggyRouteNamesFor('auth');
    $admin = ziggyRouteNamesFor('admin');

    foreach ($used as $name) {
        if (str_starts_with($name, 'admin.') || str_starts_with($name, 'pulse')) {
            expect($admin)->toContain($name)
                ->and($auth)->not->toContain($name)
                ->and($guest)->not->toContain($name);

            continue;
        }

        expect(in_array($name, $auth, true) || in_array($name, $guest, true))->toBeTrue("Falta {$name} en Ziggy");
    }
});

test('sin sesión no salen rutas de administración, pulse ni cobros', function () {
    $guest = ziggyRouteNamesFor('guest');

    expect($guest)
        ->not->toContain('admin.dashboard')
        ->not->toContain('admin.stripe-keys.update')
        ->not->toContain('pulse')
        ->not->toContain('cashier.payment')
        ->not->toContain('cashier.webhook')
        ->not->toContain('subscription.checkout')
        ->not->toContain('billing.invoices')
        ->not->toContain('messaging.index')
        ->not->toContain('vehicles.destroy')
        ->and(count($guest))->toBeLessThan(120);
});

test('con sesión normal hay rutas de la app pero no de administración; quien administra las ve', function () {
    $auth = ziggyRouteNamesFor('auth');
    $admin = ziggyRouteNamesFor('admin');

    expect($auth)
        ->toContain('dashboard', 'vehicles.destroy', 'messaging.index', 'profile.edit')
        ->not->toContain('admin.dashboard')
        ->not->toContain('admin.stripe-keys.update')
        ->not->toContain('pulse')
        ->and($admin)->toContain('admin.dashboard', 'admin.stripe-keys.update', 'pulse', 'dashboard');

    $regular = User::factory()->create();
    $superadmin = User::factory()->create()->assignRole(Role::findOrCreate('superadmin'));
    $moderator = User::factory()->create()->assignRole(Role::findOrCreate('admin'));

    expect(ZiggyRoutes::forUser(null))->toBe('guest')
        ->and(ZiggyRoutes::forUser($regular))->toBe('auth')
        ->and(ZiggyRoutes::forUser($superadmin))->toBe('admin')
        ->and(ZiggyRoutes::forUser($moderator))->toBe('admin');
});

test('la página elige el grupo de rutas según quién entra', function () {
    BladeRouteGenerator::$generated = false;
    $guestHtml = $this->get('/')->assertOk()->getContent();
    expect($guestHtml)
        ->toContain('"login"')
        ->not->toContain('"admin.dashboard"')
        ->not->toContain('"cashier.payment"');

    BladeRouteGenerator::$generated = false;
    $user = User::factory()->create();
    $userHtml = $this->actingAs($user)->get('/')->assertOk()->getContent();
    expect($userHtml)
        ->toContain('"vehicles.destroy"')
        ->not->toContain('"admin.dashboard"')
        ->not->toContain('"pulse"');

    BladeRouteGenerator::$generated = false;
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('superadmin'));
    $adminHtml = $this->actingAs($admin)->get('/')->assertOk()->getContent();
    expect($adminHtml)
        ->toContain('"admin.dashboard"')
        ->toContain('"pulse"');
});

test('al entrar, la versión de invitado de Inertia obliga a recargar la página con las rutas de la sesión', function () {
    $guestVersion = inertiaVersionFor('guest');
    $authVersion = inertiaVersionFor('auth');
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));

    $stale = $this->get('/dashboard', ['X-Inertia' => 'true', 'X-Inertia-Version' => $guestVersion]);
    $stale->assertStatus(409);
    expect($stale->headers->get('X-Inertia-Location'))->toEndWith('/dashboard');

    $this->get('/dashboard', ['X-Inertia' => 'true', 'X-Inertia-Version' => $authVersion])
        ->assertOk()
        ->assertHeader('X-Inertia', 'true')
        ->assertJsonPath('component', 'Dashboard');
});

test('al entrar como administrador solo vale la versión de administración', function () {
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('superadmin'));

    $this->actingAs($admin);

    foreach (['guest', 'auth'] as $staleGroup) {
        $this->get('/dashboard', ['X-Inertia' => 'true', 'X-Inertia-Version' => inertiaVersionFor($staleGroup)])
            ->assertStatus(409);
    }

    $this->get('/dashboard', ['X-Inertia' => 'true', 'X-Inertia-Version' => inertiaVersionFor('admin')])
        ->assertOk()
        ->assertJsonPath('component', 'Dashboard');
});

test('al salir, la versión de la sesión obliga a recargar como invitado', function () {
    $authVersion = inertiaVersionFor('auth');
    $user = User::factory()->create();

    $this->actingAs($user)->post('/logout')->assertRedirect('/');

    $stale = $this->get('/', ['X-Inertia' => 'true', 'X-Inertia-Version' => $authVersion]);
    $stale->assertStatus(409);
    expect($stale->headers->get('X-Inertia-Location'))->not->toBeEmpty();

    $this->get('/', ['X-Inertia' => 'true', 'X-Inertia-Version' => inertiaVersionFor('guest')])
        ->assertOk();
});

test('el mensaje flash se conserva tras la recarga forzada por cambio de grupo', function () {
    $guestVersion = inertiaVersionFor('guest');
    $user = User::factory()->create();

    $this->actingAs($user)->patch('/profile/visibility', ['hidden' => true])->assertRedirect();

    $this->get('/profile', ['X-Inertia' => 'true', 'X-Inertia-Version' => $guestVersion])->assertStatus(409);

    $page = $this->get('/profile')->assertOk()->viewData('page');

    expect($page['props']['flash']['success'])->toBe('Tu perfil ya no lo ven los demás.');
});

test('el grupo de rutas de Ziggy no hace más de una consulta de roles por petición', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('superadmin'));
    $admin = User::findOrFail($admin->id);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->actingAs($admin)->get('/dashboard')->assertOk();

    $roleQueries = collect(DB::getQueryLog())
        ->filter(fn (array $query) => str_contains($query['query'], 'model_has_roles'));

    expect($roleQueries)->toHaveCount(1);
});
