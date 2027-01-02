<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicle_transfers', function (Blueprint $table) {
            $table->boolean('show_open_issues')->default(false)->after('include_invoices');
        });
    }

    public function down(): void
    {
        Schema::table('vehicle_transfers', function (Blueprint $table) {
            $table->dropColumn('show_open_issues');
        });
    }
};
