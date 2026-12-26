<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('forum_topics', function (Blueprint $table) {
            $table->foreignId('solution_reply_id')->nullable()->after('hidden_at')
                ->constrained('forum_replies')->nullOnDelete();
        });

        Schema::create('forum_topic_follows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topic_id')->constrained('forum_topics')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('following')->default(true);
            $table->timestamps();

            $table->unique(['topic_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forum_topic_follows');

        Schema::table('forum_topics', function (Blueprint $table) {
            $table->dropConstrainedForeignId('solution_reply_id');
        });
    }
};
