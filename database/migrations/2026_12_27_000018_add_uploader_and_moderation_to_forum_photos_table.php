<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('forum_photos', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('file_path')->constrained()->nullOnDelete();
            $table->timestamp('hidden_at')->nullable()->after('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('forum_photos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('hidden_at');
        });
    }
};
