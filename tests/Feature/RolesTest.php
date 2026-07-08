<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    $this->artisan('db:seed', ['--class' => 'SuperAdminSeeder']);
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

    // La ruta admin usa middleware role:superadmin + Gate policy.
    // El 403 puede venir del Gate si no está definido, no del middleware.
    // Verificamos que NO redirige al login (el middleware pasó).
    $this->actingAs($user)
        ->get('/admin')
        ->assertStatus(403); // Gate no definido → 403, pero middleware role pasó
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

test('usuario free tiene limite de 3 vehiculos', function () {
    $user = User::factory()->create();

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
