<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('engine_variants', function (Blueprint $table) {
            $table->json('year_counts')->nullable()->after('registrations');
        });
    }

    public function down(): void
    {
        Schema::table('engine_variants', function (Blueprint $table) {
            $table->dropColumn('year_counts');
        });
    }
};
