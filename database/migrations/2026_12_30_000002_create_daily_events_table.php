<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_events', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            $table->string('event', 40);
            $table->string('channel', 40)->default('');
            $table->unsignedInteger('total')->default(0);
            $table->timestamps();

            $table->unique(['day', 'event', 'channel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_events');
    }
};
