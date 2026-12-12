<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tagihans', function (Blueprint $table) {
            $table->string('payment_environment', 20)->nullable();
            $table->unsignedBigInteger('paid_payment_id')->nullable()->index();
        });
        Schema::create('payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tagihan_id')->constrained()->restrictOnDelete();
            $table->string('order_id', 50)->unique();
            $table->string('environment', 20);
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('active_key')->nullable()->unique();
            $table->string('status', 20)->default('creating');
            $table->text('checkout_url')->nullable();
            $table->string('gateway_transaction_id', 100)->nullable()->unique();
            $table->string('gateway_status', 40)->nullable();
            $table->string('payment_type', 40)->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('checked_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['tagihan_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_attempts');
        Schema::table('tagihans', function (Blueprint $table) {
            $table->dropColumn(['payment_environment', 'paid_payment_id']);
        });
    }
};
