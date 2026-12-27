<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('forum_topics', function (Blueprint $table) {
            $table->foreignId('vehicle_issue_id')->nullable()->after('user_id')
                ->constrained('vehicle_issues')->nullOnDelete();
            $table->string('engine', 80)->nullable()->after('model');
            $table->unsignedInteger('km')->nullable()->after('engine');
        });
    }

    public function down(): void
    {
        Schema::table('forum_topics', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vehicle_issue_id');
            $table->dropColumn(['engine', 'km']);
        });
    }
};
