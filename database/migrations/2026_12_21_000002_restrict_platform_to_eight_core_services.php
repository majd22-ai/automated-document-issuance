<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('government_services')) {
            return;
        }

        $retiredCodes = [
            'family-record-issuance',
            'civil-record-correction',
            'passport-lost-replacement',
            'license-lost-replacement',
            'vehicle-registration-renewal',
            'vehicle-ownership-transfer',
            'traffic-violations-inquiry',
            'residency-first-issue',
            'residency-renewal',
        ];

        foreach ($retiredCodes as $code) {
            $service = DB::table('government_services')->where('code', $code)->first();
            if (! $service) {
                continue;
            }

            $hasRequests = Schema::hasTable('citizen_service_requests')
                && DB::table('citizen_service_requests')
                    ->where('government_service_id', $service->id)
                    ->orWhere('service_code', $code)
                    ->exists();

            if ($hasRequests) {
                DB::table('government_services')
                    ->where('id', $service->id)
                    ->update(['is_active' => false, 'updated_at' => now()]);
            } else {
                try {
                    if (Schema::hasTable('appointment_slots') && Schema::hasTable('citizen_appointments')) {
                        $slotIds = DB::table('appointment_slots')->where('government_service_id', $service->id)->pluck('id');
                        if ($slotIds->isNotEmpty() && ! DB::table('citizen_appointments')->whereIn('appointment_slot_id', $slotIds)->exists()) {
                            DB::table('appointment_slots')->whereIn('id', $slotIds)->delete();
                        }
                    }
                    DB::table('government_services')->where('id', $service->id)->delete();
                } catch (QueryException) {
                    DB::table('government_services')
                        ->where('id', $service->id)
                        ->update(['is_active' => false, 'updated_at' => now()]);
                }
            }
        }
    }

    public function down(): void
    {
        // Intentional no-op: retired services are not restored automatically.
    }
};
