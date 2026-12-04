<?php

use App\Models\GovernmentService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['passport-renewal', 'license-renewal'] as $code) {
            $passport = $code === 'passport-renewal';
            $label = $passport ? 'الصورة الشخصية الحديثة' : 'تقرير الفحص الطبي والنظر';
            $service = GovernmentService::where('code', $code)->first();
            $service?->forceFill([
                'fee' => '9500.00', 'currency' => 'ريال يمني',
                'renewal_window_days' => 0, 'renewal_statuses' => ['active', 'expired'],
                'required_documents' => [$label],
                'verification_rules' => ['renewal_validity' => 'any', 'documents' => [[
                    'code' => $passport ? 'renewal_photo' : 'renewal_medical',
                    'name' => $label, 'kind' => $passport ? 'photo' : 'document',
                    'allowed_mime_types' => $passport ? ['image/png', 'image/jpeg'] : ['image/png', 'image/jpeg', 'application/pdf'],
                    'requires_review' => true,
                ]]],
                'workflow_rules' => ['payment' => ['required' => true, 'stage' => 'processing']],
                'issuance_rules' => [
                    'enabled' => true, 'source_reference' => 'سياسة تجديد المحاكاة الأكاديمية في صنعاء',
                    'number_prefix' => $passport ? 'SIM-PR' : 'SIM-LR', 'include_year' => true,
                    'expiry' => ['required' => true, 'validity_days' => $passport ? 2190 : 1825],
                    'electronic_copy' => 'internal_html', 'citizen_download' => true,
                    'delivery' => ['methods' => ['pickup'], 'centers' => ['مركز الإصدار التجريبي في صنعاء']],
                    'completion_stage' => 'delivery',
                ],
            ])->save();
        }
    }

    public function down(): void
    {
        // Keep the approved policy and its references in historical requests.
    }
};
