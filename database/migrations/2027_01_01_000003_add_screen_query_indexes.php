<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEXES = [
        'garages' => [
            'garages_user_id_idx' => ['user_id'],
        ],
        'workshops' => [
            'workshops_user_id_idx' => ['user_id'],
            'workshops_verified_lat_lng_idx' => ['is_verified', 'lat', 'lng'],
        ],
        'workshop_reviews' => [
            'workshop_reviews_workshop_user_idx' => ['workshop_id', 'user_id'],
        ],
        'maintenance_entries' => [
            'maintenance_entries_workshop_verified_idx' => ['workshop_id', 'is_verified'],
        ],
        'maintenance_photos' => [
            'maintenance_photos_entry_idx' => ['maintenance_entry_id'],
        ],
        'notifications' => [
            'notifications_user_channel_created_idx' => ['user_id', 'channel', 'created_at'],
        ],
        'forum_topics' => [
            'forum_topics_hidden_replies_idx' => ['hidden_at', 'replies_count'],
            'forum_topics_hidden_solution_idx' => ['hidden_at', 'solution_reply_id'],
        ],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            Schema::table($table, function (Blueprint $blueprint) use ($indexes) {
                foreach ($indexes as $name => $columns) {
                    $blueprint->index($columns, $name);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            Schema::table($table, function (Blueprint $blueprint) use ($indexes) {
                foreach (array_keys($indexes) as $name) {
                    $blueprint->dropIndex($name);
                }
            });
        }
    }
};
