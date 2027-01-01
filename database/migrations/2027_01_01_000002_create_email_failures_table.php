<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_failures', function (Blueprint $table) {
            $table->id();
            $table->string('mailable', 150);
            $table->text('error');
            $table->timestamp('failed_at');
            $table->index('failed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_failures');
    }
};
