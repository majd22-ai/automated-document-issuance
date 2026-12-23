<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('license_renewal_settings')) {
            Schema::create('license_renewal_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedTinyInteger('years')->unique();
                $table->string('label', 80);
                $table->decimal('fee', 12, 2);
                $table->string('currency', 20)->default('ريال يمني');
                $table->boolean('is_active')->default(true);
                $table->boolean('requires_theory_test')->default(false);
                $table->boolean('requires_practical_test')->default(false);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });

            $now = now();
            DB::table('license_renewal_settings')->insert([
                [
                    'years' => 2,
                    'label' => 'سنتان (تجريبي)',
                    'fee' => '4500.00',
                    'currency' => 'ريال يمني',
                    'is_active' => true,
                    'requires_theory_test' => false,
                    'requires_practical_test' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'years' => 5,
                    'label' => '5 سنوات (تجريبي)',
                    'fee' => '9500.00',
                    'currency' => 'ريال يمني',
                    'is_active' => true,
                    'requires_theory_test' => false,
                    'requires_practical_test' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'years' => 10,
                    'label' => '10 سنوات (تجريبي)',
                    'fee' => '17000.00',
                    'currency' => 'ريال يمني',
                    'is_active' => true,
                    'requires_theory_test' => false,
                    'requires_practical_test' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }

        if (Schema::hasTable('driving_licenses') && ! Schema::hasColumn('driving_licenses', 'previous_license_id')) {
            Schema::table('driving_licenses', function (Blueprint $table) {
                $table->foreignId('previous_license_id')
                    ->nullable()
                    ->after('citizen_document_id')
                    ->constrained('driving_licenses')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('traffic_violations')) {
            Schema::table('traffic_violations', function (Blueprint $table) {
                if (! Schema::hasColumn('traffic_violations', 'wallet_type')) {
                    $table->string('wallet_type', 30)->nullable()->after('receipt_reference');
                }
                if (! Schema::hasColumn('traffic_violations', 'mock_wallet_account_id')) {
                    $table->unsignedBigInteger('mock_wallet_account_id')->nullable()->after('wallet_type');
                }
                if (! Schema::hasColumn('traffic_violations', 'payment_otp_hash')) {
                    $table->string('payment_otp_hash', 255)->nullable()->after('mock_wallet_account_id');
                }
                if (! Schema::hasColumn('traffic_violations', 'payment_otp_code')) {
                    $table->string('payment_otp_code', 16)->nullable()->after('payment_otp_hash');
                }
                if (! Schema::hasColumn('traffic_violations', 'payment_otp_expires_at')) {
                    $table->timestamp('payment_otp_expires_at')->nullable()->after('payment_otp_code');
                }
                if (! Schema::hasColumn('traffic_violations', 'payment_otp_attempts')) {
                    $table->unsignedTinyInteger('payment_otp_attempts')->default(0)->after('payment_otp_expires_at');
                }
                if (! Schema::hasColumn('traffic_violations', 'verification_token')) {
                    $table->string('verification_token', 64)->nullable()->unique()->after('payment_otp_attempts');
                }
                if (! Schema::hasColumn('traffic_violations', 'verification_token_hash')) {
                    $table->string('verification_token_hash', 64)->nullable()->unique()->after('verification_token');
                }
            });
        }
    }

    public function down(): void
    {
        // Additive migration; preserve renewal settings, licenses, and violations history.
    }
};
