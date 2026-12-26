<?php

use App\Models\User;
use App\Modules\Billing\Models\StripeConfig;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $role = Role::findOrCreate('superadmin');
    $role->givePermissionTo(Permission::findOrCreate('manage stripe keys'));
    $this->admin = User::factory()->create()->assignRole($role);
});

test('el panel abre para el superadmin y para nadie más', function () {
    actingAs($this->admin)->get(route('admin.dashboard'))->assertOk();
    actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
});

test('las claves de Stripe no vuelven al navegador y en blanco no se pisan', function () {
    StripeConfig::updateKeys(['key' => 'publicable_de_prueba', 'secret' => 'secreta_de_prueba']);

    actingAs($this->admin)->get(route('admin.stripe-keys'))
        ->assertInertia(fn ($page) => $page->where('configured.secret', true))
        ->assertDontSee('secreta_de_prueba')->assertDontSee('publicable_de_prueba');

    $this->put(route('admin.stripe-keys.update'), ['stripe_key' => 'otra', 'stripe_secret' => '']);

    expect(StripeConfig::first()->only(['key', 'secret']))->toBe(['key' => 'otra', 'secret' => 'secreta_de_prueba']);
});
