<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('EUR');
            $table->timestamp('received_at');
            $table->text('note')->nullable();
            $table->unsignedBigInteger('reverses_id')->nullable();
            $table->string('request_key')->unique();
            $table->timestamps();

            $table->index(['client_id', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_payments');
    }
};
