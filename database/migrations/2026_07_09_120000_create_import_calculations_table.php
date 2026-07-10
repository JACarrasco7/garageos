<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_calculations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('label')->nullable();
            $table->string('brand', 80)->nullable();
            $table->string('model', 120)->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->decimal('purchase_price', 10, 2);
            $table->unsignedSmallInteger('co2_emissions')->nullable();
            $table->boolean('is_new')->default(false);
            $table->string('province', 80)->default('madrid');

            $table->decimal('catalog_price_estimated', 10, 2)->nullable();
            $table->decimal('fiscal_value', 10, 2)->nullable();
            $table->decimal('depreciation_factor', 5, 4)->nullable();

            $table->decimal('iedmt_amount', 10, 2)->default(0);
            $table->decimal('iedmt_rate', 5, 4)->default(0);

            $table->string('tax_type', 10)->default('itp');
            $table->decimal('tax_rate', 5, 4)->default(0);
            $table->decimal('tax_amount', 10, 2)->default(0);

            $table->decimal('ivtm_amount', 10, 2)->default(0);
            $table->decimal('homologation_cost', 10, 2)->default(0);
            $table->decimal('transport_cost', 10, 2)->default(0);

            $table->decimal('total_taxes', 10, 2)->default(0);
            $table->decimal('total_landed', 10, 2)->default(0);

            $table->json('breakdown');

            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_calculations');
    }
};
