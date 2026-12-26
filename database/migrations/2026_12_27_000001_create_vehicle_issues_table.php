<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('maintenance_entry_id')->nullable()->constrained('maintenance_entries')->nullOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->date('reported_date');
            $table->unsignedInteger('km');
            $table->string('photo_path')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['vehicle_id', 'closed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_issues');
    }
};
