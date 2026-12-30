<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEXES = [
        'vehicles' => [
            'vehicles_garage_active_updated_idx' => ['garage_id', 'is_active', 'updated_at'],
        ],
        'forum_topics' => [
            'forum_topics_hidden_activity_idx' => ['hidden_at', 'last_activity_at'],
            'forum_topics_user_hidden_idx' => ['user_id', 'hidden_at'],
        ],
        'forum_replies' => [
            'forum_replies_topic_hidden_idx' => ['topic_id', 'hidden_at'],
        ],
        'club_cars' => [
            'club_cars_hidden_created_idx' => ['hidden_at', 'created_at'],
            'club_cars_user_hidden_idx' => ['user_id', 'hidden_at'],
        ],
        'workshops' => [
            'workshops_verified_name_idx' => ['is_verified', 'name'],
            'workshops_verified_city_idx' => ['is_verified', 'city'],
        ],
        'workshop_reviews' => [
            'workshop_reviews_visible_rating_idx' => ['workshop_id', 'hidden_at', 'rating'],
        ],
        'notifications' => [
            'notifications_user_created_idx' => ['user_id', 'created_at'],
        ],
        'conversations' => [
            'conversations_buyer_last_msg_idx' => ['buyer_id', 'last_message_at'],
            'conversations_seller_last_msg_idx' => ['seller_id', 'last_message_at'],
        ],
        'messages' => [
            'messages_conversation_unread_idx' => ['conversation_id', 'is_read'],
        ],
        'content_reports' => [
            'content_reports_resolved_created_idx' => ['resolved_at', 'created_at'],
        ],
        'vehicle_transfers' => [
            'vehicle_transfers_vehicle_accepted_idx' => ['vehicle_id', 'accepted_at'],
        ],
        'trip_routes' => [
            'trip_routes_hidden_created_idx' => ['hidden_at', 'created_at'],
        ],
        'meetups' => [
            'meetups_cancelled_hidden_starts_idx' => ['cancelled_at', 'hidden_at', 'starts_at'],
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
