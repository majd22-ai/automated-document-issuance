<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('mock_wallet_accounts')) {
            Schema::create('mock_wallet_accounts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('wallet_type', 30); // jaib, jawali
                $table->string('account_number', 40)->unique();
                $table->string('phone_number', 20);
                $table->string('holder_name', 150);
                $table->decimal('balance', 12, 2)->default('0.00');
                $table->string('currency', 20)->default('ريال يمني');
                $table->string('status', 20)->default('active'); // active, frozen, suspended
                $table->boolean('is_demo_preset')->default(false);
                $table->string('notes', 255)->nullable();
                $table->timestamps();

                $table->unique(['wallet_type', 'phone_number'], 'mock_wallet_type_phone_unique');
                $table->index(['user_id', 'wallet_type'], 'mock_wallet_user_type_idx');
            });
        }

        if (Schema::hasTable('mock_wallet_payments')) {
            Schema::table('mock_wallet_payments', function (Blueprint $table) {
                if (! Schema::hasColumn('mock_wallet_payments', 'mock_wallet_account_id')) {
                    $table->foreignId('mock_wallet_account_id')
                        ->nullable()
                        ->after('user_id')
                        ->constrained('mock_wallet_accounts')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('mock_wallet_payments', 'otp_hash')) {
                    $table->string('otp_hash', 255)->nullable()->after('payment_code');
                }
                if (! Schema::hasColumn('mock_wallet_payments', 'otp_attempts')) {
                    $table->unsignedTinyInteger('otp_attempts')->default(0)->after('otp_hash');
                }
                if (! Schema::hasColumn('mock_wallet_payments', 'verification_token')) {
                    $table->string('verification_token', 64)->nullable()->unique()->after('idempotency_key');
                }
                if (! Schema::hasColumn('mock_wallet_payments', 'verification_token_hash')) {
                    $table->string('verification_token_hash', 64)->nullable()->unique()->after('verification_token');
                }
                if (! Schema::hasColumn('mock_wallet_payments', 'active_success_charge_id')) {
                    $table->unsignedBigInteger('active_success_charge_id')->nullable()->unique()->after('request_charge_id');
                }
                if (! Schema::hasColumn('mock_wallet_payments', 'cancelled_at')) {
                    $table->timestamp('cancelled_at')->nullable()->after('paid_at');
                }
                if (! Schema::hasColumn('mock_wallet_payments', 'refunded_at')) {
                    $table->timestamp('refunded_at')->nullable()->after('cancelled_at');
                }
                if (! Schema::hasColumn('mock_wallet_payments', 'refund_reference')) {
                    $table->string('refund_reference', 64)->nullable()->unique()->after('refunded_at');
                }
                if (! Schema::hasColumn('mock_wallet_payments', 'refund_reason')) {
                    $table->string('refund_reason', 255)->nullable()->after('refund_reference');
                }
                if (! Schema::hasColumn('mock_wallet_payments', 'refunded_by')) {
                    $table->foreignId('refunded_by')
                        ->nullable()
                        ->after('refund_reason')
                        ->constrained('users')
                        ->nullOnDelete();
                }
            });
        }

        if (! Schema::hasTable('mock_wallet_transactions')) {
            Schema::create('mock_wallet_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('mock_wallet_account_id')->constrained('mock_wallet_accounts')->restrictOnDelete();
                $table->foreignId('mock_wallet_payment_id')->nullable()->constrained('mock_wallet_payments')->nullOnDelete();
                $table->string('type', 30); // credit_topup, debit_payment, credit_refund
                $table->decimal('amount', 12, 2);
                $table->decimal('balance_before', 12, 2);
                $table->decimal('balance_after', 12, 2);
                $table->string('currency', 20)->default('ريال يمني');
                $table->string('reference', 64)->unique();
                $table->string('description', 255)->nullable();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['mock_wallet_account_id', 'id'], 'mock_wallet_tx_account_idx');
            });
        }
    }

    public function down(): void
    {
        // Preserve financial simulation history; no destructive rollback.
    }
};
