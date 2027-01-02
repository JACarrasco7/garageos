<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blocker_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('blocked_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['blocker_id', 'blocked_id']);
            $table->index('blocked_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('message_policy', 10)->default('all');
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('suspended_until')->nullable();
            $table->string('suspension_reason', 500)->nullable();
            $table->foreignId('suspended_by')->nullable()->constrained('users')->nullOnDelete();
        });

        $this->deduplicateDirectConversations();
        $this->createDirectConversationIndex();
    }

    /**
     * Si ya había conversaciones directas repetidas (escritas en los dos sentidos),
     * sus mensajes pasan a la más antigua antes de crear el índice único.
     */
    public function deduplicateDirectConversations(): void
    {
        $conversations = DB::table('conversations')
            ->whereNull('listing_id')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'buyer_id', 'seller_id']);

        $groups = [];

        foreach ($conversations as $conversation) {
            $first = min((int) $conversation->buyer_id, (int) $conversation->seller_id);
            $second = max((int) $conversation->buyer_id, (int) $conversation->seller_id);
            $groups[$first.':'.$second][] = $conversation->id;
        }

        foreach ($groups as $ids) {
            if (count($ids) < 2) {
                continue;
            }

            $keep = array_shift($ids);

            foreach ($ids as $duplicateId) {
                DB::table('messages')->where('conversation_id', $duplicateId)->update(['conversation_id' => $keep]);
                DB::table('conversations')->where('id', $duplicateId)->delete();
            }
        }
    }

    /** Una sola conversación directa por pareja, escriba quien escriba primero. */
    public function createDirectConversationIndex(): void
    {
        DB::statement('CREATE UNIQUE INDEX conversations_direct_unique ON conversations ((CASE WHEN buyer_id < seller_id THEN buyer_id ELSE seller_id END), (CASE WHEN buyer_id < seller_id THEN seller_id ELSE buyer_id END)) WHERE listing_id IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS conversations_direct_unique');

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('suspended_by');
            $table->dropColumn(['message_policy', 'suspended_at', 'suspended_until', 'suspension_reason']);
        });

        Schema::dropIfExists('user_blocks');
    }
};
