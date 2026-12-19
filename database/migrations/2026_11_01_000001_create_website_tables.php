<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->boolean('is_admin')->default(false));
        Schema::create('site_contents', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('values');
            $table->timestamps();
        });
        Schema::create('demo_orders', function (Blueprint $table) {
            $table->id();
            $table->string('company_id');
            $table->uuid('operation_id');
            $table->string('reference')->unique();
            $table->string('payload_hash', 64);
            $table->text('receipt');
            $table->timestamps();
            $table->unique(['company_id', 'operation_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_orders');
        Schema::dropIfExists('site_contents');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_admin'));
    }
};
