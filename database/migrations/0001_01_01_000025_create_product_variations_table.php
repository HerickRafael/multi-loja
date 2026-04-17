<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('sku')->nullable();
            $table->string('name');
            $table->jsonb('attributes')->default('{}');
            $table->decimal('price_pix', 10, 2)->nullable();
            $table->decimal('price_full', 10, 2)->nullable();
            $table->decimal('price_card', 10, 2)->nullable();
            $table->decimal('price_boleto', 10, 2)->nullable();
            $table->unsignedSmallInteger('installments')->nullable();
            $table->decimal('installment_value', 10, 2)->nullable();
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->boolean('stock_available')->default(true);
            $table->unsignedInteger('weight_grams')->nullable();
            $table->string('image_url')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['product_id', 'position']);
            $table->unique(['product_id', 'sku']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variations');
    }
};
