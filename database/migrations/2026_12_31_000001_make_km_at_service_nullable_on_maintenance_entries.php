<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_entries', function (Blueprint $table) {
            $table->unsignedInteger('km_at_service')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('maintenance_entries')->whereNull('km_at_service')->update(['km_at_service' => 0]);

        Schema::table('maintenance_entries', function (Blueprint $table) {
            $table->unsignedInteger('km_at_service')->nullable(false)->change();
        });
    }
};
