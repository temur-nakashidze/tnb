<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_credit_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->restrictOnDelete();
            $table->string('type');
            $table->decimal('amount', 12, 2);
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->restrictOnDelete();
            $table->foreignId('client_payment_id')->nullable()->constrained('client_payments')->restrictOnDelete();
            $table->unsignedBigInteger('refund_id')->nullable();
            $table->timestamp('occurred_at');
            $table->text('note')->nullable();
            $table->string('request_key')->unique();
            $table->timestamps();

            $table->index(['client_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_credit_movements');
    }
};
