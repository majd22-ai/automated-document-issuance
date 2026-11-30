<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['can_manage_finance', 'can_manage_medical', 'can_manage_tests'] as $permissionColumn) {
            if (! Schema::hasColumn('service_review_permissions', $permissionColumn)) {
                Schema::table('service_review_permissions', fn (Blueprint $table) => $table->boolean($permissionColumn)->default(false));
            }
        }

        if (Schema::hasTable('medical_examinations') && ! Schema::hasColumn('medical_examinations', 'medical_findings')) {
            Schema::table('medical_examinations', fn (Blueprint $table) => $table->longText('medical_findings')->nullable());
        }

        if (! Schema::hasTable('driving_license_drafts')) {
            Schema::create('driving_license_drafts', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignId('user_id')->constrained()->restrictOnDelete();
                $table->foreignId('government_service_id')->constrained()->restrictOnDelete();
                $table->longText('payload');
                $table->timestamps();
                $table->unique(['user_id', 'government_service_id'], 'driving_draft_owner_service');
            });
        }

        if (Schema::hasTable('driving_license_test_attempts')) {
            if (! Schema::hasColumn('driving_license_test_attempts', 'vehicle_details')) {
                Schema::table('driving_license_test_attempts', fn (Blueprint $table) => $table->json('vehicle_details')->nullable());
            }
        } else {
            Schema::create('driving_license_test_attempts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('citizen_service_request_id')->constrained()->restrictOnDelete();
                $table->foreignId('user_id')->constrained()->restrictOnDelete();
                $table->foreignId('government_service_id')->constrained()->restrictOnDelete();
                $table->string('test_type', 20);
                $table->unsignedInteger('attempt_number');
                $table->string('result', 20);
                $table->date('tested_at');
                $table->json('scores')->nullable();
                $table->json('vehicle_details')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
                $table->timestamps();
                $table->unique(['citizen_service_request_id', 'test_type', 'attempt_number'], 'driving_test_attempt_unique');
                $table->index(['test_type', 'result', 'tested_at'], 'driving_test_result_date');
            });
        }

        if (! Schema::hasTable('bank_transfer_claims')) {
            Schema::create('bank_transfer_claims', function (Blueprint $table) {
                $table->id();
                $table->foreignId('request_charge_id')->constrained()->restrictOnDelete();
                $table->foreignId('user_id')->constrained()->restrictOnDelete();
                $table->foreignId('citizen_attachment_id')->constrained()->restrictOnDelete();
                $table->string('transfer_reference', 150)->unique();
                $table->decimal('claimed_amount', 12, 2);
                $table->string('currency', 20);
                $table->date('transferred_at');
                $table->string('status', 20)->default('pending');
                $table->text('review_reason')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
                $table->dateTime('reviewed_at')->nullable();
                $table->timestamps();
                $table->index(['request_charge_id', 'status'], 'transfer_claim_charge_status');
            });
        }

        if (! Schema::hasTable('payment_refunds')) {
            Schema::create('payment_refunds', function (Blueprint $table) {
                $table->id();
                $table->foreignId('request_charge_id')->constrained()->restrictOnDelete();
                $table->foreignId('manual_payment_id')->nullable()->constrained()->restrictOnDelete();
                $table->foreignId('mock_wallet_payment_id')->nullable()->constrained()->restrictOnDelete();
                $table->decimal('amount', 12, 2);
                $table->string('currency', 20);
                $table->string('refund_reference', 150)->unique();
                $table->string('status', 20)->default('approved');
                $table->string('reason', 1000);
                $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
                $table->dateTime('recorded_at');
                $table->timestamps();
                $table->index(['request_charge_id', 'status'], 'refund_charge_status');
            });
        }
    }

    public function down(): void
    {
        // Test results are retained as part of the operational audit history.
    }
};
