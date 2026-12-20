<?php

use Database\Seeders\PassportFirstIssueSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mock_civil_persons')) {
            Schema::table('mock_civil_persons', function (Blueprint $table) {
                if (! Schema::hasColumn('mock_civil_persons', 'gender')) {
                    $table->string('gender', 20)->nullable()->after('name');
                }
                if (! Schema::hasColumn('mock_civil_persons', 'nationality')) {
                    $table->string('nationality', 50)->default('يمني')->after('birth_place');
                }
            });

            DB::table('mock_civil_persons')
                ->whereNull('gender')
                ->whereIn('family_role', ['mother', 'daughter'])
                ->update(['gender' => 'أنثى', 'nationality' => 'يمني']);

            DB::table('mock_civil_persons')
                ->whereNull('gender')
                ->update(['gender' => 'ذكر', 'nationality' => 'يمني']);

            DB::table('mock_civil_persons')
                ->whereNull('nationality')
                ->update(['nationality' => 'يمني']);
        }

        if (! Schema::hasTable('passport_offices')) {
            Schema::create('passport_offices', function (Blueprint $table) {
                $table->id();
                $table->string('name', 180);
                $table->string('code', 50)->unique('uq_po_code');
                $table->foreignId('governorate_id')->constrained('residence_governorates', 'id', 'fk_po_governorate')->restrictOnDelete();
                $table->string('address', 300);
                $table->string('phone', 30)->nullable();
                $table->boolean('is_active')->default(true);
                $table->boolean('accepts_new_issuance')->default(true);
                $table->boolean('is_demo')->default(true);
                $table->timestamps();

                $table->index(['governorate_id', 'is_active', 'accepts_new_issuance'], 'idx_po_gov_active_accept');
            });
        }

        if (! Schema::hasTable('passport_office_employees')) {
            Schema::create('passport_office_employees', function (Blueprint $table) {
                $table->id();
                $table->foreignId('office_id')->constrained('passport_offices', 'id', 'fk_poe_office')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users', 'id', 'fk_poe_user')->cascadeOnDelete();
                $table->boolean('can_review')->default(false);
                $table->boolean('can_approve')->default(false);
                $table->boolean('can_issue')->default(false);
                $table->boolean('can_deliver')->default(false);
                $table->boolean('can_view_reports')->default(false);
                $table->boolean('is_active')->default(true);
                $table->foreignId('granted_by')->nullable()->constrained('users', 'id', 'fk_poe_granted_by')->nullOnDelete();
                $table->timestamps();

                $table->unique(['office_id', 'user_id'], 'uq_poe_office_user');
                $table->index(['user_id', 'is_active'], 'idx_poe_user_active');
            });
        }

        if (! Schema::hasTable('passport_fee_settings')) {
            Schema::create('passport_fee_settings', function (Blueprint $table) {
                $table->id();
                $table->decimal('amount', 12, 2);
                $table->string('currency', 30)->default('ريال يمني');
                $table->date('effective_from');
                $table->boolean('is_active')->default(true);
                $table->string('notes', 500)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users', 'id', 'fk_pfs_created_by')->nullOnDelete();
                $table->timestamps();

                $table->index(['is_active', 'effective_from'], 'idx_pfs_active_from');
            });
        }

        if (! Schema::hasTable('passport_office_schedules')) {
            Schema::create('passport_office_schedules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('office_id')->constrained('passport_offices', 'id', 'fk_pos_office')->cascadeOnDelete();
                $table->date('schedule_date');
                $table->time('start_time');
                $table->time('end_time');
                $table->unsignedInteger('capacity')->default(10);
                $table->unsignedInteger('booked_count')->default(0);
                $table->boolean('is_active')->default(true);
                $table->boolean('is_day_blocked')->default(false);
                $table->foreignId('created_by')->nullable()->constrained('users', 'id', 'fk_pos_created_by')->nullOnDelete();
                $table->timestamps();

                $table->unique(['office_id', 'schedule_date', 'start_time'], 'uq_pos_office_date_time');
                $table->index(['office_id', 'schedule_date', 'is_active'], 'idx_pos_office_date_active');
            });
        }

        if (! Schema::hasTable('passport_applications')) {
            Schema::create('passport_applications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('citizen_service_request_id')->unique('uq_pa_csr_id')->constrained('citizen_service_requests', 'id', 'fk_pa_csr')->cascadeOnDelete();
                $table->string('application_number', 40)->unique('uq_pa_app_num');
                $table->foreignId('applicant_user_id')->constrained('users', 'id', 'fk_pa_applicant')->restrictOnDelete();
                $table->string('passport_holder_type', 20); // self | minor
                $table->foreignId('passport_holder_civil_record_id')->nullable()->constrained('mock_civil_persons', 'id', 'fk_pa_holder_civil')->nullOnDelete();
                $table->foreignId('guardian_user_id')->nullable()->constrained('users', 'id', 'fk_pa_guardian_user')->nullOnDelete();
                $table->foreignId('guardian_civil_record_id')->nullable()->constrained('mock_civil_persons', 'id', 'fk_pa_guardian_civil')->nullOnDelete();
                $table->string('guardian_relationship', 80)->nullable();
                $table->string('guardian_phone', 30)->nullable();
                $table->foreignId('office_id')->constrained('passport_offices', 'id', 'fk_pa_office')->restrictOnDelete();
                $table->foreignId('governorate_id')->constrained('residence_governorates', 'id', 'fk_pa_governorate')->restrictOnDelete();
                $table->string('application_status', 40)->default('Draft')->index('idx_pa_status');
                $table->string('payment_status', 30)->default('unpaid');
                $table->unsignedBigInteger('appointment_id')->nullable();

                $table->json('holder_civil_snapshot')->nullable();
                $table->json('guardian_civil_snapshot')->nullable();
                $table->string('civil_source', 100)->nullable();
                $table->timestamp('civil_verified_at')->nullable();

                $table->boolean('minor_has_national_id')->default(false);
                $table->string('minor_birth_cert_number', 80)->nullable();
                $table->date('minor_birth_cert_issued_at')->nullable();
                $table->string('minor_birth_cert_issuer', 180)->nullable();
                $table->string('minor_birth_record_number', 80)->nullable();

                $table->string('occupation', 150)->nullable();
                $table->string('education_level', 150)->nullable();
                $table->string('employer', 180)->nullable();
                $table->string('current_address', 300)->nullable();
                $table->unsignedBigInteger('address_governorate_id')->nullable();
                $table->string('address_district', 150)->nullable();
                $table->string('phone', 30)->nullable();
                $table->string('alt_phone', 30)->nullable();
                $table->string('email', 150)->nullable();
                $table->string('issuance_reason', 40)->nullable();
                $table->string('issuance_reason_other', 300)->nullable();

                $table->boolean('declaration_accepted')->default(false);
                $table->timestamp('declared_at')->nullable();

                $table->json('review_checklist')->nullable();
                $table->timestamp('document_previewed_at')->nullable();
                $table->unsignedBigInteger('document_previewed_by')->nullable();
                $table->text('staff_notes')->nullable();

                $table->json('correction_fields')->nullable();
                $table->json('correction_documents')->nullable();
                $table->text('correction_note')->nullable();

                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamp('accepted_at')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamp('issued_at')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->unsignedBigInteger('delivered_by')->nullable();
                $table->timestamp('no_show_at')->nullable();

                $table->string('active_holder_key', 100)->nullable()->unique('uq_pa_active_holder');
                $table->timestamps();

                $table->index(['office_id', 'application_status'], 'idx_pa_office_status');
                $table->index(['applicant_user_id', 'application_status'], 'idx_pa_applicant_status');
            });
        }

        if (! Schema::hasTable('passport_appointments')) {
            Schema::create('passport_appointments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('passport_application_id')->constrained('passport_applications', 'id', 'fk_papp_app')->cascadeOnDelete();
                $table->foreignId('office_id')->constrained('passport_offices', 'id', 'fk_papp_office')->restrictOnDelete();
                $table->foreignId('schedule_id')->constrained('passport_office_schedules', 'id', 'fk_papp_schedule')->restrictOnDelete();
                $table->string('status', 40);
                $table->date('appointment_date');
                $table->time('start_time');
                $table->time('end_time');
                $table->text('instructions')->nullable();
                $table->foreignId('booked_by')->nullable()->constrained('users', 'id', 'fk_papp_booked_by')->nullOnDelete();
                $table->timestamp('confirmed_at')->nullable();
                $table->timestamp('no_show_marked_at')->nullable();
                $table->unsignedBigInteger('no_show_marked_by')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['passport_application_id', 'status'], 'idx_papp_app_status');
            });
        }

        if (! Schema::hasTable('passport_application_attachments')) {
            Schema::create('passport_application_attachments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('passport_application_id')->constrained('passport_applications', 'id', 'fk_paa_app')->cascadeOnDelete();
                $table->foreignId('citizen_attachment_id')->constrained('citizen_attachments', 'id', 'fk_paa_att')->cascadeOnDelete();
                $table->string('document_kind', 60);
                $table->string('document_label', 150);
                $table->unsignedInteger('version_number')->default(1);
                $table->boolean('is_current')->default(true);
                $table->string('review_status', 30)->default('pending');
                $table->string('review_note', 500)->nullable();
                $table->unsignedBigInteger('uploaded_by')->nullable();
                $table->timestamps();

                $table->index(['passport_application_id', 'document_kind', 'is_current'], 'idx_paa_app_kind_curr');
            });
        }

        if (! Schema::hasTable('passport_application_status_history')) {
            Schema::create('passport_application_status_history', function (Blueprint $table) {
                $table->id();
                $table->foreignId('passport_application_id')->constrained('passport_applications', 'id', 'fk_pash_app')->cascadeOnDelete();
                $table->string('from_status', 40)->nullable();
                $table->string('to_status', 40);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('actor_role', 30)->nullable();
                $table->text('note')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamp('occurred_at');
                $table->timestamps();

                $table->index(['passport_application_id', 'occurred_at'], 'idx_pash_app_time');
            });
        }

        if (! Schema::hasTable('passport_application_corrections')) {
            Schema::create('passport_application_corrections', function (Blueprint $table) {
                $table->id();
                $table->foreignId('passport_application_id')->constrained('passport_applications', 'id', 'fk_pac_app')->cascadeOnDelete();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('actor_type', 30);
                $table->string('field_name', 80);
                $table->string('field_label', 150);
                $table->text('old_value')->nullable();
                $table->text('new_value')->nullable();
                $table->text('reason')->nullable();
                $table->timestamps();

                $table->index(['passport_application_id', 'created_at'], 'idx_pac_app_created');
            });
        }

        if (! Schema::hasTable('passport_document_records')) {
            Schema::create('passport_document_records', function (Blueprint $table) {
                $table->id();
                $table->foreignId('passport_application_id')->unique('uq_pdr_app_id')->constrained('passport_applications', 'id', 'fk_pdr_app')->cascadeOnDelete();
                $table->foreignId('citizen_document_id')->nullable()->constrained('citizen_documents', 'id', 'fk_pdr_doc')->nullOnDelete();
                $table->string('passport_number', 60)->unique('uq_pdr_number');
                $table->string('verification_code', 64)->unique('uq_pdr_verify');
                $table->string('holder_name', 200);
                $table->json('holder_snapshot');
                $table->unsignedBigInteger('office_id');
                $table->string('status', 30)->default('issued');
                $table->unsignedBigInteger('issued_by')->nullable();
                $table->timestamp('issued_at')->nullable();
                $table->unsignedBigInteger('delivered_by')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->string('pdf_path', 255)->nullable();
                $table->timestamps();
            });
        }

        if (app()->environment('local')) {
            app(PassportFirstIssueSeeder::class)->run();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('passport_document_records');
        Schema::dropIfExists('passport_application_corrections');
        Schema::dropIfExists('passport_application_status_history');
        Schema::dropIfExists('passport_application_attachments');
        Schema::dropIfExists('passport_appointments');
        Schema::dropIfExists('passport_applications');
        Schema::dropIfExists('passport_office_schedules');
        Schema::dropIfExists('passport_fee_settings');
        Schema::dropIfExists('passport_office_employees');
        Schema::dropIfExists('passport_offices');
    }
};
