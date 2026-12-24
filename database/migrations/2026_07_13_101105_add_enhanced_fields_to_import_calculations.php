<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('import_calculations', function (Blueprint $table) {
            $table->string('locality', 120)->nullable()->after('province');
            $table->string('origin_location', 60)->nullable()->after('locality');
            $table->string('transport_mode', 20)->default('truck')->after('origin_location');
            $table->unsignedInteger('transport_km')->nullable()->after('transport_mode');
            $table->decimal('seguro_cost', 10, 2)->nullable()->after('transport_cost');
            $table->decimal('fixed_costs_total', 10, 2)->nullable()->after('seguro_cost');
            $table->unsignedInteger('estimated_days')->nullable()->after('fixed_costs_total');
            $table->decimal('market_avg_price', 10, 2)->nullable()->after('estimated_days');
            $table->json('market_comparison')->nullable()->after('market_avg_price');
            $table->unsignedTinyInteger('opportunity_score')->nullable()->after('market_comparison');
        });
    }

    public function down(): void
    {
        Schema::table('import_calculations', function (Blueprint $table) {
            $table->dropColumn([
                'locality', 'origin_location', 'transport_mode', 'transport_km',
                'seguro_cost', 'fixed_costs_total', 'estimated_days',
                'market_avg_price', 'market_comparison', 'opportunity_score',
            ]);
        });
    }
};
