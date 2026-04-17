<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->timestamp('jit_verified_at')->nullable()->after('meta');
            $table->string('jit_source', 20)->nullable()->after('jit_verified_at'); // realtime|cache|fallback
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['jit_verified_at', 'jit_source']);
        });
    }
};
