<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workshop_quotes', function (Blueprint $table) {
            $table->date('valid_until')->nullable();
            $table->text('decline_reason')->nullable();
            $table->foreignId('maintenance_entry_id')->nullable()->constrained('maintenance_entries')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('workshop_quotes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('maintenance_entry_id');
            $table->dropColumn(['valid_until', 'decline_reason']);
        });
    }
};
