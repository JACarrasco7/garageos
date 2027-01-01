<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_inspection_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_id')->constrained('vehicle_imports')->cascadeOnDelete();
            $table->string('section'); // EXTERIOR, MECÁNICA, INTERIOR
            $table->integer('order');
            $table->text('label');
            $table->enum('status', ['ok', 'review', 'pending'])->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('import_comparables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_id')->constrained('vehicle_imports')->cascadeOnDelete();
            $table->string('portal');
            $table->string('url')->nullable();
            $table->string('motor')->nullable();
            $table->integer('cv')->nullable();
            $table->string('year')->nullable();
            $table->integer('km')->nullable();
            $table->integer('price')->nullable();
            $table->string('location')->nullable();
            $table->text('notes')->nullable();
        });

        Schema::create('import_itinerary', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_id')->constrained('vehicle_imports')->cascadeOnDelete();
            $table->string('day'); // Día 1, Día de vuelta, Tras llegada
            $table->text('segment');
            $table->string('duration')->nullable();
            $table->integer('cost')->default(0);
            $table->text('notes')->nullable();
        });

        Schema::create('import_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_id')->constrained('vehicle_imports')->cascadeOnDelete();
            $table->string('role'); // Vendedor, Gestoría, ITV, etc.
            $table->string('name')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_inspection_items');
        Schema::dropIfExists('import_comparables');
        Schema::dropIfExists('import_itinerary');
        Schema::dropIfExists('import_contacts');
    }
};
