<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('variation')->nullable();
            $table->boolean('available');
            $table->unsignedInteger('quantity_observed')->nullable();
            $table->string('confidence');     // high | medium | low
            $table->string('source');         // dom | api | manual
            $table->json('signals')->nullable();  // evidências que geraram o score
            $table->string('extractor_version')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'created_at']);
            $table->index('confidence');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_snapshots');
    }
};
