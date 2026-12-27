<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workshop_quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workshop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->string('work_type', 50);
            $table->text('message');
            $table->string('vehicle_brand', 50);
            $table->string('vehicle_model', 80);
            $table->unsignedSmallInteger('vehicle_year')->nullable();
            $table->string('vehicle_fuel_type', 20)->nullable();
            $table->unsignedInteger('vehicle_engine_cc')->nullable();
            $table->unsignedSmallInteger('vehicle_power_hp')->nullable();
            $table->unsignedInteger('vehicle_km')->nullable();
            $table->string('plate', 10)->nullable();
            $table->string('vin', 17)->nullable();
            $table->string('status', 20)->default('pending');
            $table->decimal('amount', 10, 2)->nullable();
            $table->text('response_note')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['workshop_id', 'status']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workshop_quotes');
    }
};
