<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->boolean('share_enabled')->default(true);
            $table->date('share_expires_at')->nullable();
            $table->boolean('share_issues')->default(false);
            $table->boolean('share_private')->default(false);
        });

        Schema::table('vehicle_share_links', function (Blueprint $table) {
            $table->date('expires_at')->nullable();
        });

        // Las averías dejan de salir por defecto también en los enlaces con nombre ya creados.
        DB::table('vehicle_share_links')->update(['can_view_issues' => false]);

        Schema::create('vehicle_share_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('vehicle_share_link_id')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->timestamp('visited_at');
            $table->timestamps();

            $table->index(['vehicle_id', 'visited_at']);
            $table->index(['vehicle_share_link_id', 'visited_at']);
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->timestamp('buyer_archived_at')->nullable();
            $table->timestamp('seller_archived_at')->nullable();
        });

        // Lo que ya estaba archivado con el sistema anterior lo queda para los dos participantes.
        DB::table('conversations')
            ->where('status', 'archived')
            ->update(['buyer_archived_at' => now(), 'seller_archived_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropColumn(['buyer_archived_at', 'seller_archived_at']);
        });

        Schema::dropIfExists('vehicle_share_visits');

        Schema::table('vehicle_share_links', function (Blueprint $table) {
            $table->dropColumn('expires_at');
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['share_enabled', 'share_expires_at', 'share_issues', 'share_private']);
        });
    }
};
