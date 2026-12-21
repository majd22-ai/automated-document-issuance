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

        DB::table('government_services')
            ->where('code', 'identity-lost')
            ->update([
                'name' => 'بدل فاقد أو تالف البطاقة الشخصية',
                'description' => 'خدمة الأحوال المدنية لإصدار بطاقة شخصية بديلة في حال فقدان أو تلف البطاقة الحالية.',
                'updated_at' => now(),
            ]);

        $retiredCodes = ['identity-damaged', 'death-certificate-first-issue'];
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
        if (! Schema::hasTable('government_services')) {
            return;
        }

        DB::table('government_services')
            ->where('code', 'identity-lost')
            ->update([
                'name' => 'بدل فاقد البطاقة الشخصية',
                'updated_at' => now(),
            ]);
    }
};
