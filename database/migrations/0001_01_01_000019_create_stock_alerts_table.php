<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30); // low_stock, out_of_stock, back_in_stock, price_change, sync_failed
            $table->string('severity', 15)->default('warning'); // info, warning, critical
            $table->string('message');
            $table->json('context')->nullable();
            $table->boolean('resolved')->default(false);
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['resolved', 'severity', 'created_at']);
            $table->index(['product_id', 'type']);
        });

        Schema::create('stock_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->integer('quantity_before')->nullable();
            $table->integer('quantity_after')->nullable();
            $table->string('confidence_before', 10)->nullable();
            $table->string('confidence_after', 10)->nullable();
            $table->boolean('available_before')->nullable();
            $table->boolean('available_after')->nullable();
            $table->json('variants_data')->nullable();
            $table->integer('response_time_ms')->nullable();
            $table->string('source', 30)->default('auto');
            $table->boolean('success')->default(true);
            $table->string('error_message')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'created_at']);
            $table->index(['success', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_sync_logs');
        Schema::dropIfExists('stock_alerts');
    }
};
