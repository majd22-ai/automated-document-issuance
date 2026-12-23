<?php

namespace App\Services\Licensing;

use App\Models\CitizenDocument;
use App\Models\DrivingLicense;
use App\Models\GovernmentService;
use App\Models\LicenseApplication;
use App\Models\User;
use App\Services\Notifications\CitizenUpdates;
use App\Services\Oversight\AuditTrail;
use App\Services\Pdf\PdfGenerator;
use App\Services\Pdf\VerificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class LicenseIssuer
{
    public function __construct(private AuditTrail $audit, private CitizenUpdates $updates, private VerificationService $verification, private PdfGenerator $pdf) {}

    public function issue(User $head, LicenseApplication $app, ?string $note): LicenseApplication
    {
        return DB::transaction(function () use ($head, $app, $note) {
            $locked = LicenseApplication::whereKey($app->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'referred') {
                throw ValidationException::withMessages(['application' => 'لا يمكن الاعتماد قبل إحالة الطلب من موظف المرور.']);
            }
            $personal = $locked->personal_data ?? [];
            $extra = $locked->extra_data ?? [];
            $number = $this->number();
            $issuedAt = today();
            $expires = today()->addYears((int) config('licensing.license_validity_years'));
            $token = $this->verification->issueToken();
            $medical = $locked->codeFor('medical');

            $document = (new CitizenDocument)->forceFill([
                'user_id' => $locked->user_id,
                'government_service_id' => GovernmentService::where('code', 'license-first-issue')->value('id'),
                'document_type' => GovernmentService::DOCUMENT_TYPES['driving_license'], 'document_type_code' => 'driving_license',
                'document_number' => $number, 'status' => 'active', 'issued_at' => $issuedAt, 'expires_at' => $expires,
                'issued_by' => $head->id, 'issued_recorded_at' => now(),
                'holder_snapshot' => [
                    'name' => $personal['name_ar'] ?? '', 'name_en' => $extra['name_en'] ?? null, 'national_id' => $locked->national_id,
                    'license_class' => $locked->license_class, 'birth_date' => $personal['birth_date'] ?? null,
                    'nationality' => $personal['nationality'] ?? null, 'blood_group' => $extra['blood_type'] ?? null,
                    'medical_exam_id' => $medical?->exam_id, 'license_application_id' => $locked->id,
                ],
                'verification_token' => $token['token'], 'verification_token_hash' => $token['hash'], 'workflow_version' => 0,
            ]);
            $document->save();

            $license = (new DrivingLicense)->forceFill([
                'license_number' => $number, 'license_application_id' => $locked->id, 'user_id' => $locked->user_id, 'person_id' => $locked->person_id,
                'citizen_document_id' => $document->id, 'license_class' => $locked->license_class, 'issued_at' => $issuedAt,
                'expires_at' => $expires, 'status' => 'active', 'issued_by' => $head->id,
            ]);
            $license->save();

            $this->pdf->generate($document, 'driving_license', $head); // existing unified PDF mechanism

            $locked->forceFill(['status' => 'issued', 'head_id' => $head->id, 'head_note' => $note, 'decided_at' => now(), 'version' => $locked->version + 1])->save();
            $this->audit->record('license_application.issued', 'license_application', $locked->id, $head, 'success', ['action' => 'issued', 'from_status' => 'referred', 'to_status' => 'issued']);
            if ($citizen = User::find($locked->user_id)) {
                $this->updates->notify($citizen, 'license-issued:'.$locked->id, 'license_application', 'صدرت رخصة القيادة', 'تم اعتماد طلبك '.$locked->reference.' وإصدار رخصة القيادة رقم '.$number.'.', null, $document->id);
            }

            return $locked;
        });
    }

    private function number(): string
    {
        do {
            $number = 'DL-'.now()->format('Y').'-'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
        } while (DrivingLicense::where('license_number', $number)->exists() || CitizenDocument::where('document_number', $number)->exists());

        return $number;
    }
}
