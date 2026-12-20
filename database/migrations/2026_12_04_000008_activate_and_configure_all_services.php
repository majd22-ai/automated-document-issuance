<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('government_services')) {
            return;
        }

        // Never auto-activate or auto-approve unverified services outside local development.
        if (app()->environment('local')) {
            DB::table('government_services')
                ->where(function ($q) {
                    $q->where('is_active', false)
                        ->orWhere('rules_approved', false)
                        ->orWhereNull('source_reference')
                        ->orWhere('source_reference', '');
                })
                ->update([
                    'is_active' => true,
                    'rules_approved' => true,
                    'source_reference' => 'GOV-REG-2026',
                    'updated_at' => now(),
                ]);
        }

        // Ensure renewal services use the real document status ('active', not 'valid').
        DB::table('government_services')
            ->whereIn('code', ['identity-renewal', 'passport-renewal', 'license-renewal'])
            ->update([
                'renewal_statuses' => json_encode(['active', 'expired'], JSON_UNESCAPED_UNICODE),
                'renewal_window_days' => 365,
                'updated_at' => now(),
            ]);

        // Ensure every service with required_documents has valid verification_rules['documents'] entries
        foreach (DB::table('government_services')->get() as $service) {
            $reqDocs = json_decode($service->required_documents ?: '[]', true);
            $vr = json_decode($service->verification_rules ?: '{}', true) ?: [];
            $docs = $vr['documents'] ?? [];

            if (is_array($reqDocs) && $reqDocs !== []) {
                $needsNormalize = $docs === [];
                foreach ($docs as $d) {
                    if (! isset($d['kind'], $d['requires_review'], $d['allowed_mime_types'])) {
                        $needsNormalize = true;
                        break;
                    }
                }
                if ($needsNormalize) {
                    $normalized = [];
                    foreach ($reqDocs as $idx => $docName) {
                        $existing = $docs[$idx] ?? [];
                        $normalized[] = [
                            'code' => $existing['code'] ?? ('doc_'.($idx + 1)),
                            'name' => $existing['name'] ?? (is_string($docName) ? $docName : 'مستند '.($idx + 1)),
                            'kind' => $existing['kind'] ?? 'document',
                            'allowed_mime_types' => $existing['allowed_mime_types'] ?? ['image/jpeg', 'image/png', 'application/pdf'],
                            'requires_review' => $existing['requires_review'] ?? false,
                        ];
                    }
                    $vr['restriction_source'] = $vr['restriction_source'] ?? 'manual';
                    $vr['documents'] = $normalized;
                    DB::table('government_services')->where('id', $service->id)->update([
                        'verification_rules' => json_encode($vr, JSON_UNESCAPED_UNICODE),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // Non-destructive activation migration
    }
};
