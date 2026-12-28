<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meetup_attendees', function (Blueprint $table) {
            $table->foreignId('club_car_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('meetup_attendees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('club_car_id');
        });
    }
};
