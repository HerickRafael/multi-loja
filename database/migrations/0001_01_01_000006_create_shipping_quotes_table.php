<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider');          // frenet | correios | supplier:litoral
            $table->string('service_name');      // PAC, Sedex, etc.
            $table->string('zip_destination', 10);
            $table->string('zip_origin', 10);
            $table->decimal('price', 10, 2);
            $table->unsignedSmallInteger('delivery_days');
            $table->decimal('weight_kg', 8, 3)->nullable();
            $table->boolean('is_free')->default(false);
            $table->boolean('success')->default(true);
            $table->string('error_message')->nullable();
            $table->unsignedInteger('response_time_ms')->nullable();
            $table->timestamps();

            $table->index(['provider', 'created_at']);
            $table->index('zip_destination');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_quotes');
    }
};
