<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('simulated_police_reports')) {
            Schema::create('simulated_police_reports', function (Blueprint $table) {
                $table->id();
                $table->string('report_number', 40)->unique();
                $table->foreignId('citizen_id')->constrained('users')->cascadeOnDelete();
                $table->string('citizen_name', 150);
                $table->string('national_number', 30)->nullable();
                $table->string('residence', 200);
                $table->date('loss_date');
                $table->string('loss_location', 200);
                $table->string('loss_circumstances', 120)->nullable();
                $table->text('additional_details')->nullable();
                $table->string('police_station_name', 160);
                $table->timestamp('report_date');
                $table->string('report_status', 60)->default('registered');
                $table->string('report_pdf_path', 255)->nullable();
                $table->string('idempotency_key', 80)->nullable()->unique();
                $table->timestamps();

                $table->index(['citizen_id', 'report_status']);
            });
        }

        if (! Schema::hasTable('simulated_publication_requests')) {
            Schema::create('simulated_publication_requests', function (Blueprint $table) {
                $table->id();
                $table->string('request_number', 40)->unique();
                $table->foreignId('police_report_id')->constrained('simulated_police_reports')->restrictOnDelete();
                $table->foreignId('citizen_id')->constrained('users')->cascadeOnDelete();
                $table->string('citizen_name', 150);
                $table->string('card_number', 40)->nullable();
                $table->date('card_issue_date')->nullable();
                $table->string('card_issue_governorate', 80);
                $table->date('loss_date');
                $table->string('loss_location', 200);
                $table->string('police_report_number', 40)->index();
                $table->string('police_station_name', 160);
                $table->string('phone_number', 30);
                $table->string('publication_register_number', 40)->unique('sim_pub_reg_num_unique');
                $table->timestamp('submission_date');
                $table->date('simulated_publication_date');
                $table->string('request_status', 60)->default('published');
                $table->string('newspaper_pdf_path', 255)->nullable();
                $table->string('publication_certificate_pdf_path', 255)->nullable();
                $table->string('idempotency_key', 80)->nullable()->unique();
                $table->timestamps();

                $table->index(['citizen_id', 'request_status']);
            });
        }

        if (! Schema::hasTable('simulated_document_bundles')) {
            Schema::create('simulated_document_bundles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('citizen_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('police_report_id')->constrained('simulated_police_reports')->restrictOnDelete();
                $table->foreignId('publication_request_id')->constrained('simulated_publication_requests')->restrictOnDelete();
                $table->string('bundle_number', 40)->unique();
                $table->string('pdf_path', 255)->nullable();
                $table->timestamps();

                $table->unique(['police_report_id', 'publication_request_id'], 'sim_bundle_report_pub_unique');
            });
        }

        if (Schema::hasTable('lost_card_cases') && ! Schema::hasColumn('lost_card_cases', 'simulated_police_report_id')) {
            Schema::table('lost_card_cases', function (Blueprint $table) {
                $table->foreignId('simulated_police_report_id')->nullable()->after('user_id')->constrained('simulated_police_reports')->nullOnDelete();
                $table->foreignId('simulated_publication_request_id')->nullable()->after('simulated_police_report_id')->constrained('simulated_publication_requests')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('lost_card_cases') && Schema::hasColumn('lost_card_cases', 'simulated_police_report_id')) {
            Schema::table('lost_card_cases', function (Blueprint $table) {
                $table->dropConstrainedForeignId('simulated_publication_request_id');
                $table->dropConstrainedForeignId('simulated_police_report_id');
            });
        }
        Schema::dropIfExists('simulated_document_bundles');
        Schema::dropIfExists('simulated_publication_requests');
        Schema::dropIfExists('simulated_police_reports');
    }
};
