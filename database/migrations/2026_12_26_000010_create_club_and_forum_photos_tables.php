<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('club_cars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body')->nullable();
            $table->timestamp('hidden_at')->nullable();
            $table->timestamps();
        });

        Schema::create('club_car_likes', function (Blueprint $table) {
            $table->foreignId('club_car_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['club_car_id', 'user_id']);
        });

        Schema::create('forum_photos', function (Blueprint $table) {
            $table->id();
            $table->morphs('photoable');
            $table->string('file_path');
            $table->timestamps();
        });

        // La lista de tipos la valida la app: con un enum, cada tipo nuevo exige tocar la tabla.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE maintenance_entries DROP CONSTRAINT IF EXISTS maintenance_entries_type_check');
        }

        Schema::table('maintenance_entries', fn (Blueprint $table) => $table->string('type', 30)->change());
    }

    public function down(): void
    {
        Schema::dropIfExists('forum_photos');
        Schema::dropIfExists('club_car_likes');
        Schema::dropIfExists('club_cars');
    }
};
