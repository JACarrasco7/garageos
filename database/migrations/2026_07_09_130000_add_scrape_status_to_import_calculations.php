<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('import_calculations', function (Blueprint $table) {
            $table->string('scrape_status')->default('pending')->after('province');
            $table->json('scraped_data')->nullable()->after('scrape_status');
            $table->text('scrape_error')->nullable()->after('scraped_data');
        });
    }

    public function down(): void
    {
        Schema::table('import_calculations', function (Blueprint $table) {
            $table->dropColumn(['scrape_status', 'scraped_data', 'scrape_error']);
        });
    }
};
