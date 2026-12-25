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
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->string('unit');
            $table->string('type');
            $table->timestamp('occurred_at');
            $table->unsignedBigInteger('purchase_item_id')->nullable();
            $table->string('reason');
            $table->text('note')->nullable();
            $table->foreignId('reverses_id')->nullable()->constrained('stock_movements')->restrictOnDelete();
            $table->string('request_key')->nullable()->unique();
            $table->timestamps();
            $table->index(['product_id', 'occurred_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
