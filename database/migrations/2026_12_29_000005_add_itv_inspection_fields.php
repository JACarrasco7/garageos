<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->boolean('share_itv')->default(false);
            $table->boolean('itv_is_turismo')->default(true);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('alert_in_app')->default(true);
            $table->boolean('alert_by_email')->default(true);
        });

        Schema::table('maintenance_entries', function (Blueprint $table) {
            $table->string('itv_station', 150)->nullable();
            $table->string('itv_result', 30)->nullable();
            $table->json('itv_defects')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_entries', function (Blueprint $table) {
            $table->dropColumn(['itv_station', 'itv_result', 'itv_defects']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['alert_in_app', 'alert_by_email']);
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['share_itv', 'itv_is_turismo']);
        });
    }
};
