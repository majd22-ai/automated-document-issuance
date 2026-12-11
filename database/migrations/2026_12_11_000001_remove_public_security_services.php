<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const SERVICES = [
        'criminal-clearance-first-issue', 'firearm-license-first-issue',
        'airgun-license-loss-damage', 'security-statement-request',
    ];

    private const TABLES = ['criminal_clearances', 'firearm_licenses', 'airgun_loss_reports', 'security_statements'];

    public function up(): void
    {
        $ids = DB::table('government_services')->whereIn('code', self::SERVICES)->pluck('id');
        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                throw new RuntimeException("Refusing to drop $table while it contains issued records.");
            }
        }
        if (DB::table('citizen_service_requests')->whereIn('service_code', self::SERVICES)->exists()
            || DB::table('citizen_documents')->whereIn('document_type_code', self::TABLES_DOCUMENT_TYPES)->exists()) {
            throw new RuntimeException('Refusing to remove services with historical requests or documents.');
        }
        $related = [
            'appointment_slots', 'birth_certificate_drafts', 'citizen_appointments', 'citizen_attachments',
            'citizen_documents', 'citizen_service_assessments', 'citizen_service_requests', 'driving_license_drafts',
            'driving_license_test_attempts', 'identity_card_forms', 'medical_examinations', 'request_charges',
        ];
        foreach ($related as $table) {
            if (Schema::hasTable($table) && DB::table($table)->whereIn('government_service_id', $ids)->exists()) {
                throw new RuntimeException("Refusing to remove services referenced by $table.");
            }
        }

        DB::transaction(function () use ($ids) {
            DB::table('service_review_permissions')->whereIn('government_service_id', $ids)->delete();
            DB::table('government_services')->whereIn('id', $ids)->delete();
        });

        foreach (self::TABLES as $table) {
            Schema::dropIfExists($table);
        }
    }

    private const TABLES_DOCUMENT_TYPES = ['criminal_clearance', 'firearm_license', 'airgun_loss_report', 'security_statement'];

    public function down(): void
    {
        throw new RuntimeException('Restoring removed services requires restoring their schema and configuration from backup.');
    }
};
