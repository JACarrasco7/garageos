<?php

use Database\Seeders\RoleSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Roles y permisos base hacen falta al desplegar, sin depender de DatabaseSeeder.
     */
    public function up(): void
    {
        (new RoleSeeder())->run();
    }

    public function down(): void
    {
        // Son datos vivos de la app: revertir la migración no debe borrarlos.
    }
};
