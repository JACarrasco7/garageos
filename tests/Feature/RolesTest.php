<?php

use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    $this->artisan('db:seed', ['--class' => 'SuperAdminSeeder']);
});

test('la migración de datos crea roles y permisos y se puede repetir', function () {
    Role::query()->delete();
    Permission::query()->delete();

    $migration = require database_path('migrations/2026_12_30_000002_seed_roles_and_permissions.php');
    $migration->up();
    $migration->up();

    expect(Role::orderBy('name')->pluck('name')->all())->toBe(['admin', 'importer', 'user', 'workshop'])
        ->and(Permission::count())->toBe(7)
        ->and(Role::findByName('user')->hasPermissionTo('user.manage_profile'))->toBeTrue()
        ->and(Role::findByName('admin')->hasPermissionTo('admin.manage_roles'))->toBeTrue();
});

test('usuario registrado tiene rol user', function () {
    $user = User::factory()->create();
    $user->assignRole('user');

    expect($user->hasRole('user'))->toBeTrue();
    expect($user->isUser())->toBeTrue();
    expect($user->isAdmin())->toBeFalse();
    expect($user->isImporter())->toBeFalse();
    expect($user->isSuperAdmin())->toBeFalse();
});

test('usuario admin tiene helpers correctos', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    expect($user->isAdmin())->toBeTrue();
    expect($user->isUser())->toBeFalse();
});

test('usuario importer tiene helpers correctos', function () {
    $user = User::factory()->create();
    $user->assignRole('importer');

    expect($user->isImporter())->toBeTrue();
});

test('usuario superadmin tiene helper correcto', function () {
    $user = User::factory()->create();
    $user->assignRole('superadmin');

    expect($user->isSuperAdmin())->toBeTrue();
});

test('rol workshop existe en base de datos', function () {
    $role = Role::where('name', 'workshop')->first();

    expect($role)->not->toBeNull();
    expect($role->description)->toBe('Taller mecánico');
});

test('middleware role permite acceso con rol correcto', function () {
    $user = User::factory()->create();
    $user->assignRole('superadmin');

    $this->actingAs($user)->get('/admin')->assertOk();
});

test('middleware role deniega acceso sin rol correcto', function () {
    $user = User::factory()->create();
    $user->assignRole('user');

    $this->actingAs($user)
        ->get('/admin')
        ->assertStatus(403);
});

test('middleware role requiere autenticacion', function () {
    $this->get('/admin')
        ->assertStatus(302)
        ->assertRedirect(route('login'));
});

test('usuario sin suscripcion tiene plan key free', function () {
    $user = User::factory()->create();

    expect($user->getPlanKey())->toBe('free');
});

test('usuario free no tiene limite de vehiculos salvo que se active el tope', function () {
    $user = User::factory()->create();

    expect($user->getVehicleLimit())->toBeNull();

    config(['subscription.vehicle_limit_enabled' => true]);
    expect($user->getVehicleLimit())->toBe(3);
});

test('usuario free tiene feature marketplace.view', function () {
    $user = User::factory()->create();

    expect($user->hasFeature('marketplace.view'))->toBeTrue();
    expect($user->hasFeature('marketplace.create'))->toBeFalse();
    expect($user->hasFeature('imports.create'))->toBeFalse();
});

test('scopes de roles funcionan', function () {
    User::factory()->create(['name' => 'Admin User'])->assignRole('admin');
    User::factory()->create(['name' => 'Importer User'])->assignRole('importer');
    User::factory()->create(['name' => 'Normal User'])->assignRole('user');

    expect(User::admins()->count())->toBe(1);
    expect(User::importers()->count())->toBe(1);
});
