<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_payment_id')->nullable()->constrained('client_payments')->restrictOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->restrictOnDelete();
            $table->string('kind');
            $table->decimal('amount', 12, 2);
            $table->timestamps();

            $table->index(['client_payment_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_payment_allocations');
    }
};
