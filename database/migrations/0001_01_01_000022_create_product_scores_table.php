<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->float('value_score')->default(0);        // VS: velocity × margin
            $table->float('effort_score')->default(0);        // ES: inverse of scraping failure rate
            $table->float('operational_impact')->default(0);  // OI: stock decay velocity
            $table->float('priority_score')->default(0);      // PS = W1*VS + W2*ES + W3*OI
            $table->char('abc_category', 1)->default('C');    // A, B, or C
            $table->timestamp('next_sync_at')->nullable();
            $table->timestamp('recalculated_at')->nullable();
            $table->timestamps();

            $table->unique('product_id');
            $table->index('priority_score');
            $table->index(['abc_category', 'next_sync_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_scores');
    }
};
