<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_credit_movements', function (Blueprint $table) {
            $table->foreign('refund_id')->references('id')->on('refunds')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('client_credit_movements', function (Blueprint $table) {
            $table->dropForeign(['refund_id']);
        });
    }
};
