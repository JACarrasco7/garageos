<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_intervals', function (Blueprint $table) {
            $table->foreignId('vehicle_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->string('name', 80)->nullable()->after('description');
            $table->boolean('is_suggested')->default(false)->after('name');
            $table->index(['vehicle_id', 'type']);
        });

        Schema::table('alert_rules', function (Blueprint $table) {
            $table->foreignId('maintenance_interval_id')
                ->nullable()
                ->after('vehicle_id')
                ->constrained('maintenance_intervals')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('alert_rules', function (Blueprint $table) {
            $table->dropConstrainedForeignId('maintenance_interval_id');
        });

        Schema::table('maintenance_intervals', function (Blueprint $table) {
            $table->dropIndex(['vehicle_id', 'type']);
            $table->dropConstrainedForeignId('vehicle_id');
            $table->dropColumn(['name', 'is_suggested']);
        });
    }
};
