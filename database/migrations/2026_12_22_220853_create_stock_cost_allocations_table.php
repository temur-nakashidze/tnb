<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stock_cost_allocations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('service_consumption_id')->nullable();
            $table->foreignId('stock_cost_layer_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_cost', 14, 6);
            $table->string('currency', 3)->default('EUR');
            $table->string('request_key')->nullable();
            $table->timestamps();
            $table->index(['service_consumption_id', 'stock_cost_layer_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_cost_allocations');
    }
};
