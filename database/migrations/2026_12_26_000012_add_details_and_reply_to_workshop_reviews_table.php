<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workshop_reviews', function (Blueprint $table) {
            $table->string('work_type', 50)->nullable();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->decimal('cost', 10, 2)->nullable();
            $table->text('reply')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('workshop_reviews', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vehicle_id');
            $table->dropColumn(['work_type', 'cost', 'reply']);
        });
    }
};
