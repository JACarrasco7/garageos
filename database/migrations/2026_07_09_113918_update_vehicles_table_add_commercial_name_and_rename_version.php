<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table("vehicles", function (Blueprint $table) {
            $table->renameColumn("version", "generation");
            $table->string("commercial_name")->nullable()->after("generation");
        });
    }

    public function down(): void
    {
        Schema::table("vehicles", function (Blueprint $table) {
            $table->renameColumn("generation", "version");
            $table->dropColumn("commercial_name");
        });
    }
};
