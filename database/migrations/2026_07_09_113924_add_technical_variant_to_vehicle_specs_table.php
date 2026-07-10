<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table("vehicle_specs", function (Blueprint $table) {
            $table->string("technical_variant")->nullable()->after("vehicle_id");
        });
    }

    public function down(): void
    {
        Schema::table("vehicle_specs", function (Blueprint $table) {
            $table->dropColumn("technical_variant");
        });
    }
};
