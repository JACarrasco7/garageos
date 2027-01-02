<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['maintenance_entries', 'km_history', 'vehicle_issues'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->unsignedBigInteger('created_by')->nullable()->after('vehicle_id');
            });

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropForeign(['created_by']);
            });

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn('created_by');
            });
        }
    }
};
