<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_category_id')->constrained('store_categories')->cascadeOnDelete();
            $table->foreignId('supplier_category_id')->constrained('categories')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['store_category_id', 'supplier_category_id'], 'cat_mapping_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_mappings');
    }
};
