<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Quien ya aceptó leer facturas con IA conserva el permiso al unificarlo con el de documentos.
        DB::table('users')
            ->whereNull('ai_document_consent_at')
            ->whereNotNull('ai_invoice_consent_at')
            ->update(['ai_document_consent_at' => DB::raw('ai_invoice_consent_at')]);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('ai_invoice_consent_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('ai_invoice_consent_at')->nullable();
        });
    }
};
