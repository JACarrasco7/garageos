<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meetup_waitlist', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meetup_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('club_car_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['meetup_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meetup_waitlist');
    }
};
