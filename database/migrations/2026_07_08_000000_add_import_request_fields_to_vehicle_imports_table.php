<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicle_imports', function (Blueprint $table) {
            $table->decimal('budget_min', 12, 2)->nullable()->after('co2_emissions');
            $table->decimal('budget_max', 12, 2)->nullable()->after('budget_min');
            $table->string('link')->nullable()->after('budget_max');
            $table->integer('min_year')->nullable()->after('link');
            $table->integer('min_power_kw')->nullable()->after('min_year');
            $table->string('color')->nullable()->after('min_power_kw');
            $table->text('description')->nullable()->after('color');
        });
    }

    public function down(): void
    {
        Schema::table('vehicle_imports', function (Blueprint $table) {
            $table->dropColumn([
                'budget_min',
                'budget_max',
                'link',
                'min_year',
                'min_power_kw',
                'color',
                'description',
            ]);
        });
    }
};
