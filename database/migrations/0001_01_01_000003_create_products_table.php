<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('external_id')->nullable();
            $table->string('slug');
            $table->string('url')->unique();
            $table->string('name');
            $table->string('supplier_code')->nullable();       // Cod
            $table->string('supplier_ref')->nullable();        // Ref
            $table->string('brand')->nullable();               // Fornecedor/marca
            $table->text('description')->nullable();
            $table->json('images')->nullable();
            $table->json('variations')->nullable();
            $table->string('content_hash')->nullable();        // detectar mudança
            $table->string('extractor_version')->nullable();   // rastrear parser
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['supplier_id', 'external_id']);
            $table->index(['supplier_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
