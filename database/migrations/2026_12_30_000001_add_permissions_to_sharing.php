<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PERMISSION_COLUMNS = [
        'can_view_history',
        'can_view_photos',
        'can_view_invoices',
        'can_view_documents',
        'can_view_expenses',
        'can_view_private',
        'can_view_issues',
        'can_view_alerts',
        'can_view_km',
        'can_add_maintenance',
        'can_update_km',
        'can_add_issues',
    ];

    private const LINK_PERMISSION_COLUMNS = [
        'can_view_history',
        'can_view_photos',
        'can_view_invoices',
        'can_view_documents',
        'can_view_expenses',
        'can_view_private',
        'can_view_issues',
        'can_view_alerts',
        'can_view_km',
    ];

    public function up(): void
    {
        Schema::table('vehicle_members', function (Blueprint $table) {
            foreach (self::PERMISSION_COLUMNS as $column) {
                $table->boolean($column)->default(false);
            }
        });

        // Quien ya compartía el coche conserva la vista y las acciones de siempre, sin ganar permisos nuevos.
        DB::table('vehicle_members')->update([
            'can_view_history' => true,
            'can_view_issues' => true,
            'can_view_alerts' => true,
            'can_view_km' => true,
            'can_add_maintenance' => true,
            'can_update_km' => true,
            'can_add_issues' => true,
        ]);

        Schema::create('vehicle_share_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('token', 64)->unique();

            foreach (self::LINK_PERMISSION_COLUMNS as $column) {
                $table->boolean($column)->default(false);
            }

            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['vehicle_id', 'revoked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_share_links');

        Schema::table('vehicle_members', function (Blueprint $table) {
            $table->dropColumn(self::PERMISSION_COLUMNS);
        });
    }
};
