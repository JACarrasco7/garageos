<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engine_variants', function (Blueprint $table) {
            $table->id();
            $table->string('brand', 50);
            $table->string('model', 80);
            $table->string('commercial_name', 100)->nullable();
            $table->enum('fuel_type', ['gasolina', 'diesel', 'hibrido', 'electrico', 'glp']);
            $table->integer('engine_cc')->nullable();
            $table->decimal('power_kw', 6, 2);
            $table->integer('co2')->nullable();
            $table->unsignedSmallInteger('year_from');
            $table->unsignedSmallInteger('year_to')->nullable();
            $table->enum('source', ['dgt', 'boe']);
            $table->string('source_ref', 255)->nullable();
            $table->unsignedInteger('registrations')->default(0);
            $table->timestamps();

            $table->index(['brand', 'model']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engine_variants');
    }
};
