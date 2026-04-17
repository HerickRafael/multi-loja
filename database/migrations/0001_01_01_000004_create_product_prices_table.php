<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->decimal('price_full', 10, 2);
            $table->decimal('price_pix', 10, 2)->nullable();
            $table->decimal('price_boleto', 10, 2)->nullable();
            $table->decimal('price_card', 10, 2)->nullable();
            $table->unsignedSmallInteger('installments')->nullable();
            $table->decimal('installment_value', 10, 2)->nullable();
            $table->string('source')->default('dom');   // dom | api | manual
            $table->string('extractor_version')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_prices');
    }
};
