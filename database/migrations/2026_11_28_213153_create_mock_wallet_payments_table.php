<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mock_wallet_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('citizen_service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('request_charge_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('wallet_type', 30); // jaib, jawali
            $table->string('transaction_reference', 64)->unique();
            $table->string('payment_code', 32)->index();
            $table->string('phone_number', 20)->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 20);
            $table->string('status', 30)->default('PENDING'); // PENDING, SUCCESS, FAILED, EXPIRED, ALREADY_USED
            $table->string('failure_reason', 255)->nullable();
            $table->string('idempotency_key', 64)->nullable()->index();
            $table->timestamp('code_expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('gateway_response')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mock_wallet_payments');
    }
};
