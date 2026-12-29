<?php

use App\Models\User;
use App\Modules\Maintenance\Models\Workshop;

$datos = fn (array $extra = []) => array_merge([
    'name' => 'Talleres Sur', 'address' => 'Calle Mayor 1', 'city' => 'Lepe', 'phone' => '600000000',
], $extra);

test('el directorio y la ficha del taller usan la app con sesión y el diseño público sin ella', function () {
    $workshop = Workshop::factory()->create(['is_verified' => true]);
    $user = User::factory()->create();

    $this->get(route('workshops.public'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Workshop/Index')->where('auth.user', null));
    $this->get(route('workshops.public.show', $workshop))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Workshop/Show')->where('auth.user', null));

    $this->actingAs($user);
    $this->get(route('workshops.public'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Workshop/Index')->where('auth.user.id', $user->id));
    $this->get(route('workshops.public.show', $workshop))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Workshop/Show')->where('auth.user.id', $user->id));

    foreach (['Workshop/Index', 'Workshop/Show'] as $component) {
        $vue = file_get_contents(resource_path("js/Pages/{$component}.vue"));
        expect($vue)
            ->toContain("import WebLayout from '@/layouts/WebLayout.vue'")
            ->toContain("import PublicLayout from '@/layouts/PublicLayout.vue'")
            ->toContain('const layout = computed(() => (loggedIn.value ? WebLayout : PublicLayout))')
            ->toContain('<component :is="layout">');
    }
});

test('el directorio compacta los filtros en escritorio y los pliega en móvil', function () {
    $index = file_get_contents(resource_path('js/Pages/Workshop/Index.vue'));

    expect($index)
        ->toContain('const showMoreFilters = ref(false)')
        ->toContain(':aria-expanded="showMoreFilters"')
        ->toContain(":class=\"showMoreFilters ? 'grid' : 'hidden md:grid'\"")
        ->toContain('lg:grid-cols-2')
        ->toContain('lg:sticky')
        ->toContain('height-class="h-64 lg:h-[26rem]"');

    $map = file_get_contents(resource_path('js/Components/WorkshopMap.vue'));
    expect($map)
        ->toContain("heightClass: 'h-72'")
        ->toContain("['relative z-0 w-full rounded-xl', props.heightClass]");
});

test('el taller marca su sitio y sale en el mapa del directorio', function () use ($datos) {
    $owner = User::factory()->create();

    $this->actingAs($owner)->post(route('workshops.save'), $datos(['lat' => 37.254, 'lng' => -7.204]))->assertSessionHasNoErrors();
    Workshop::firstWhere('user_id', $owner->id)->update(['is_verified' => true]);

    $this->get(route('workshops.public'))->assertInertia(fn ($page) => $page->has('places', 1)->where('places.0.lat', 37.254));
});

test('afinar el punto no obliga a verificar otra vez, moverlo lejos sí', function () use ($datos) {
    $owner = User::factory()->create();
    $this->actingAs($owner)->post(route('workshops.save'), $datos(['lat' => 37.254, 'lng' => -7.204]));
    $workshop = Workshop::firstWhere('user_id', $owner->id);
    $workshop->update(['is_verified' => true]);

    $this->post(route('workshops.save'), $datos(['lat' => 37.2545, 'lng' => -7.204]));
    expect($workshop->refresh()->is_verified)->toBeTrue();

    $this->post(route('workshops.save'), $datos(['lat' => 40.4, 'lng' => -3.7]));
    expect($workshop->refresh()->is_verified)->toBeFalse();
});

test('el punto va completo y dentro del mundo', function () use ($datos) {
    $this->actingAs(User::factory()->create())->post(route('workshops.save'), $datos(['lat' => 200]))
        ->assertSessionHasErrors(['lat', 'lng']);
});
