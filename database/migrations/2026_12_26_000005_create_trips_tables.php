<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('region', 100);
            $table->json('points');
            $table->decimal('distance_km', 7, 1);
            $table->timestamp('hidden_at')->nullable();
            $table->timestamps();

            $table->index('region');
        });

        Schema::create('meetups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('trip_route_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 150);
            $table->text('description');
            $table->string('place', 200);
            $table->string('city', 100);
            $table->dateTime('starts_at')->index();
            $table->unsignedSmallInteger('max_attendees')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('hidden_at')->nullable();
            $table->timestamps();
        });

        Schema::create('meetup_attendees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meetup_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['meetup_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meetup_attendees');
        Schema::dropIfExists('meetups');
        Schema::dropIfExists('trip_routes');
    }
};
