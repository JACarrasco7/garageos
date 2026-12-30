<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE documents DROP CONSTRAINT IF EXISTS documents_type_check');
        }

        Schema::table('documents', fn (Blueprint $table) => $table->string('type', 30)->change());
    }

    public function down(): void
    {
        // No se vuelve al enum: borraría los documentos de tipo ficha.
    }
};
