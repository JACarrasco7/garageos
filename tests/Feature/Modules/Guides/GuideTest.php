<?php

use App\Models\User;
use App\Modules\Guides\Models\Guide;
use Database\Seeders\GuideSeeder;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->admin = User::factory()->create()->assignRole(Role::findOrCreate('superadmin'));
    $this->data = ['title' => 'Cambiar el aceite', 'summary' => 'Paso a paso', 'body' => "## Antes\n<script>alert(1)</script>\n[malo](javascript:alert(1))"];
});

test('las guías usan el diseño de la app con sesión y el público sin ella', function () {
    $guide = Guide::create([
        'author_id' => $this->admin->id,
        'title' => 'Guía publicada',
        'slug' => 'guia-publicada',
        'summary' => 'Resumen',
        'body' => 'Texto',
        'published_at' => now(),
    ]);
    $user = User::factory()->create();

    $this->get(route('guides.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Guides/Index')->where('auth.user', null));
    $this->get(route('guides.show', $guide->slug))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Guides/Show')->where('auth.user', null));

    actingAs($user);
    $this->get(route('guides.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Guides/Index')->where('auth.user.id', $user->id));
    $this->get(route('guides.show', $guide->slug))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Guides/Show')->where('auth.user.id', $user->id));

    foreach (['Guides/Index', 'Guides/Show'] as $component) {
        $vue = file_get_contents(resource_path("js/Pages/{$component}.vue"));
        expect($vue)
            ->toContain("import WebLayout from '@/layouts/WebLayout.vue'")
            ->toContain("import PublicLayout from '@/layouts/PublicLayout.vue'")
            ->toContain('const layout = computed(() => (loggedIn.value ? WebLayout : PublicLayout))')
            ->toContain('<component :is="layout">');
    }
});

test('un borrador solo lo ve quien administra, y al publicarlo lo ve cualquiera', function () {
    actingAs($this->admin)->post(route('guides.store'), $this->data)->assertRedirect(route('guides.show', 'cambiar-el-aceite'));
    $guide = Guide::sole();
    auth()->logout();

    $this->get(route('guides.show', $guide->slug))->assertNotFound();
    $this->get(route('guides.index'))->assertInertia(fn ($page) => $page->has('guides', 0));

    actingAs($this->admin)->put(route('guides.update', $guide), [...$this->data, 'published' => true]);
    // Ya publicada, cambiar el título no cambia su dirección.
    $this->put(route('guides.update', $guide), [...$this->data, 'title' => 'Otro título', 'published' => true]);
    auth()->logout();

    $this->get('/guias/cambiar-el-aceite')->assertOk()->assertInertia(fn ($page) => $page
        ->where('guide.title', 'Otro título')
        ->where('guide.html', fn (string $html) => str_contains($html, '<h2>Antes</h2>')
            && ! str_contains($html, '<script') && ! str_contains($html, 'javascript:')));
});

test('un usuario normal no puede escribir guías', function () {
    actingAs(User::factory()->create());

    $this->get(route('guides.create'))->assertForbidden();
    $this->post(route('guides.store'), $this->data)->assertForbidden();
});

test('las guías iniciales entran como borrador y no se duplican', function () {
    $this->seed(GuideSeeder::class);
    $this->seed(GuideSeeder::class);

    expect(Guide::count())->toBe(4)
        ->and(Guide::whereNotNull('published_at')->count())->toBe(0)
        ->and(Guide::where('slug', 'cuando-toca-la-itv')->sole()->html())->toContain('<table>');
});
