<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_consumptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_service_id')->constrained('appointment_services')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->string('unit');
            $table->unsignedBigInteger('stock_movement_id')->nullable();
            $table->decimal('cost_total', 12, 2)->nullable();
            $table->boolean('cost_incomplete')->default(false);
            $table->timestamps();
        });

        Schema::table('stock_cost_allocations', function (Blueprint $table) {
            $table->foreign('service_consumption_id')->references('id')->on('service_consumptions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stock_cost_allocations', function (Blueprint $table) {
            $table->dropForeign(['service_consumption_id']);
        });

        Schema::dropIfExists('service_consumptions');
    }
};
