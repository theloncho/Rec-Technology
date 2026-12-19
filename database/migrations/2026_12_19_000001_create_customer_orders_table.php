<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('driver', 16);
            $table->string('company_id', 80);
            $table->string('reference', 100);
            $table->string('order_number', 80)->nullable();
            $table->unsignedBigInteger('total_cents');
            $table->timestamp('received_at');

            $table->unique(['driver', 'company_id', 'reference']);
            $table->index(['user_id', 'driver', 'company_id', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_orders');
    }
};
