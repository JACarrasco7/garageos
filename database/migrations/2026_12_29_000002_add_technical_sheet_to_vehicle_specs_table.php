<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicle_specs', function (Blueprint $table) {
            $table->string('engine_code', 30)->nullable();
            $table->unsignedTinyInteger('cylinders')->nullable();
            $table->decimal('fiscal_power', 5, 2)->nullable();
            $table->unsignedInteger('kerb_weight')->nullable();
            $table->unsignedInteger('gross_weight')->nullable();
            $table->unsignedInteger('axle_weight_front')->nullable();
            $table->unsignedInteger('axle_weight_rear')->nullable();
            $table->unsignedInteger('trailer_weight_unbraked')->nullable();
            $table->unsignedInteger('trailer_weight_braked')->nullable();
            $table->string('tire_size_standard', 120)->nullable();
            $table->string('tire_size_alternate', 120)->nullable();
            $table->unsignedSmallInteger('length_mm')->nullable();
            $table->unsignedSmallInteger('width_mm')->nullable();
            $table->unsignedSmallInteger('height_mm')->nullable();
            $table->unsignedSmallInteger('wheelbase_mm')->nullable();
            $table->unsignedSmallInteger('front_track_mm')->nullable();
            $table->unsignedSmallInteger('rear_track_mm')->nullable();
            $table->unsignedTinyInteger('gears')->nullable();
            $table->string('homologation_code', 60)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('vehicle_specs', function (Blueprint $table) {
            $table->dropColumn([
                'engine_code',
                'cylinders',
                'fiscal_power',
                'kerb_weight',
                'gross_weight',
                'axle_weight_front',
                'axle_weight_rear',
                'trailer_weight_unbraked',
                'trailer_weight_braked',
                'tire_size_standard',
                'tire_size_alternate',
                'length_mm',
                'width_mm',
                'height_mm',
                'wheelbase_mm',
                'front_track_mm',
                'rear_track_mm',
                'gears',
                'homologation_code',
            ]);
        });
    }
};
