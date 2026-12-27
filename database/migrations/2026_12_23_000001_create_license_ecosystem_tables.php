<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive migration: partner institutions (simulated), exam records, verification codes,
 * license applications and issued driving licenses. No existing table is dropped or rewritten.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('institutions', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20); // medical | theory_center | practical_center
            $table->string('code', 30)->unique();
            $table->string('name', 190);
            $table->string('city', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['type', 'is_active']);
        });

        if (! Schema::hasColumn('users', 'institution_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('institution_id')->nullable()->index();
            });
        }

        Schema::create('medical_exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions');
            $table->unsignedBigInteger('person_id');
            $table->foreign('person_id')->references('id')->on('mock_civil_persons');
            $table->string('national_id', 20);
            $table->foreignId('examiner_id')->constrained('users');
            $table->string('examiner_name', 190);
            $table->string('upper_limbs', 30);
            $table->string('lower_limbs', 30);
            $table->string('disability', 30);
            $table->string('vision', 30);
            $table->boolean('uses_glasses')->default(false);
            $table->string('hearing', 30);
            $table->string('psychological', 30);
            $table->string('physical', 30);
            $table->text('notes')->nullable();
            $table->string('outcome', 20); // fit | unfit
            $table->string('status', 20)->default('pending_approval'); // pending_approval | approved
            $table->date('examined_at');
            $table->dateTime('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['national_id', 'status']);
        });

        Schema::create('theory_exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions');
            $table->unsignedBigInteger('person_id');
            $table->foreign('person_id')->references('id')->on('mock_civil_persons');
            $table->string('national_id', 20);
            $table->foreignId('examiner_id')->constrained('users');
            $table->string('examiner_name', 190);
            $table->unsignedTinyInteger('traffic_rules_score');
            $table->unsignedTinyInteger('signs_score');
            $table->unsignedTinyInteger('mechanics_score');
            $table->unsignedTinyInteger('first_aid_score');
            $table->unsignedTinyInteger('total_score');
            $table->boolean('passed');
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('pending_approval');
            $table->date('tested_at');
            $table->dateTime('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['national_id', 'status']);
        });

        Schema::create('practical_exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions');
            $table->unsignedBigInteger('person_id');
            $table->foreign('person_id')->references('id')->on('mock_civil_persons');
            $table->string('national_id', 20);
            $table->foreignId('examiner_id')->constrained('users');
            $table->string('examiner_name', 190);
            $table->string('license_class', 60);
            $table->unsignedTinyInteger('vehicle_control_score');
            $table->unsignedTinyInteger('start_stop_score');
            $table->unsignedTinyInteger('signals_score');
            $table->unsignedTinyInteger('turning_score');
            $table->unsignedTinyInteger('reversing_score');
            $table->unsignedTinyInteger('parking_score');
            $table->unsignedTinyInteger('safe_driving_score');
            $table->unsignedTinyInteger('total_score');
            $table->boolean('passed');
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('pending_approval');
            $table->date('tested_at');
            $table->dateTime('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['national_id', 'status']);
        });

        Schema::create('license_applications', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('user_id')->constrained('users');
            $table->unsignedBigInteger('person_id');
            $table->foreign('person_id')->references('id')->on('mock_civil_persons');
            $table->string('national_id', 20)->index();
            $table->string('license_class', 60)->nullable();
            $table->string('status', 20)->default('draft'); // draft|submitted|returned|rejected|referred|issued
            $table->longText('personal_data')->nullable();
            $table->longText('extra_data')->nullable();
            $table->unsignedBigInteger('medical_code_id')->nullable()->unique();
            $table->unsignedBigInteger('theory_code_id')->nullable()->unique();
            $table->unsignedBigInteger('practical_code_id')->nullable()->unique();
            $table->dateTime('declared_at')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('officer_id')->nullable()->constrained('users');
            $table->text('officer_note')->nullable();
            $table->dateTime('referred_at')->nullable();
            $table->foreignId('head_id')->nullable()->constrained('users');
            $table->text('head_note')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->text('citizen_visible_reason')->nullable();
            $table->unsignedInteger('version')->default(0);
            $table->timestamps();
            $table->index(['user_id', 'status']);
            $table->index('status');
        });

        Schema::create('verification_codes', function (Blueprint $table) {
            $table->id();
            $table->char('code_hash', 64)->unique();
            $table->text('code_encrypted');
            $table->string('exam_type', 10); // medical | theory | practical
            $table->unsignedBigInteger('exam_id');
            $table->unsignedBigInteger('person_id');
            $table->foreign('person_id')->references('id')->on('mock_civil_persons');
            $table->string('national_id', 20);
            $table->foreignId('institution_id')->constrained('institutions');
            $table->foreignId('issued_by')->constrained('users');
            $table->dateTime('issued_at');
            $table->dateTime('expires_at');
            $table->string('status', 15)->default('active'); // active | used | revoked
            $table->foreignId('license_application_id')->nullable()->constrained('license_applications');
            $table->dateTime('used_at')->nullable();
            $table->dateTime('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->unique(['exam_type', 'exam_id']);
            $table->index(['national_id', 'exam_type']);
        });

        Schema::table('license_applications', function (Blueprint $table) {
            $table->foreign('medical_code_id')->references('id')->on('verification_codes')->nullOnDelete();
            $table->foreign('theory_code_id')->references('id')->on('verification_codes')->nullOnDelete();
            $table->foreign('practical_code_id')->references('id')->on('verification_codes')->nullOnDelete();
        });

        Schema::create('driving_licenses', function (Blueprint $table) {
            $table->id();
            $table->string('license_number', 40)->unique();
            $table->foreignId('license_application_id')->unique()->constrained('license_applications');
            $table->foreignId('user_id')->constrained('users');
            $table->unsignedBigInteger('person_id');
            $table->foreign('person_id')->references('id')->on('mock_civil_persons');
            $table->unsignedBigInteger('citizen_document_id')->nullable()->index();
            $table->string('license_class', 60);
            $table->date('issued_at');
            $table->date('expires_at');
            $table->string('status', 20)->default('active');
            $table->foreignId('issued_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('simulated_sms_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->string('national_id', 20)->nullable()->index();
            $table->string('phone', 30)->nullable();
            $table->string('kind', 30);
            $table->text('body');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        // Intentionally non-destructive for the simulation: only drops tables created here.
        Schema::dropIfExists('simulated_sms_messages');
        Schema::dropIfExists('driving_licenses');
        Schema::table('license_applications', function (Blueprint $table) {
            $table->dropForeign(['medical_code_id']);
            $table->dropForeign(['theory_code_id']);
            $table->dropForeign(['practical_code_id']);
        });
        Schema::dropIfExists('verification_codes');
        Schema::dropIfExists('license_applications');
        Schema::dropIfExists('practical_exams');
        Schema::dropIfExists('theory_exams');
        Schema::dropIfExists('medical_exams');
        if (Schema::hasColumn('users', 'institution_id')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('institution_id'));
        }
        Schema::dropIfExists('institutions');
    }
};
