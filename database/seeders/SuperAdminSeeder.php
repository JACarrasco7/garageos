<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        // Crear rol SuperAdmin
        $superAdmin = Role::firstOrCreate(
            ['name' => 'superadmin'],
            [
                'guard_name' => 'web',
                'description' => 'Administrador total con acceso a todo',
            ]
        );

        // Permisos para Stripe
        $stripePermissions = [
            'manage stripe keys',
            'view stripe dashboard',
            'process payments',
            'view transactions',
        ];

        foreach ($stripePermissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        // Asignar permisos al SuperAdmin
        $superAdmin->givePermissionTo($stripePermissions);

        // Si ya existe, no se le toca la contraseña.
        $password = env('SUPERADMIN_PASSWORD') ?: Str::password(20);

        $user = User::firstOrCreate(
            ['email' => env('SUPERADMIN_EMAIL') ?: 'jacararsco@garageos.com'],
            ['name' => 'Jacar', 'password' => $password],
        );

        if ($user->wasRecentlyCreated) {
            $user->forceFill(['email_verified_at' => now()])->save();
            $this->command->warn("SuperAdmin creado: {$user->email} / {$password} (apúntala, no se vuelve a mostrar)");
        }

        $user->assignRole('superadmin');
    }
}
