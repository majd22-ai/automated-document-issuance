<?php

namespace App\Services\Passport;

use App\Enums\PassportApplicationStatus as Status;
use App\Models\CitizenAttachment;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\PassportApplication;
use App\Models\PassportOffice;
use App\Models\PassportOfficeSchedule;
use App\Models\User;
use App\Services\Attachments\ValidateAttachmentFile;
use App\Services\Oversight\AuditTrail;
use App\Services\Registration\MockCivilSystems;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PassportWorkflow
{
    public const CODE = 'passport-first-issue';

    public function __construct(private PassportCivilLookupService $civil, private PassportNotificationService $notifications) {}

    public function identity(User $citizen, array $input): array
    {
        abort_unless(MockCivilSystems::enabled() && $citizen->is_active && $citizen->role === 'citizen'
            && ! $citizen->needsCitizenActivation(), 403);
        $minor = $input['passport_holder_type'] === 'minor';
        $guardian = $minor ? $this->civil->lookupGuardian($citizen, $input['national_id']) : null;
        $holder = $minor ? $this->civil->lookupMinor($citizen, $guardian['snapshot'], $input)
            : $this->civil->lookupAdult($citizen, $input['national_id']);

        return [$holder, $guardian];
    }

    public function submit(User $citizen, array $input, array $files): PassportApplication
    {
        $paths = [];
        try {
            return DB::transaction(function () use ($citizen, $input, $files, &$paths) {
                $citizen = User::whereKey($citizen->id)->lockForUpdate()->firstOrFail();
                $service = GovernmentService::where('code', self::CODE)->where('is_active', true)->where('rules_approved', true)->firstOrFail();
                $office = PassportOffice::whereKey($input['office_id'])->where('governorate_id', $input['governorate_id'])
                    ->where('is_active', true)->where('accepts_new_issuance', true)->firstOrFail();
                [$holder, $guardian] = $this->identity($citizen, $input);
                DB::table('mock_civil_persons')->where('id', $holder['civil_record_id'])->lockForUpdate()->first();
                $open = PassportApplication::where('passport_holder_civil_record_id', $holder['civil_record_id'])->whereNotNull('active_holder_key')->first();
                if ($open) {
                    throw ValidationException::withMessages(['national_id' => $open->applicant_user_id === $citizen->id
                        ? 'يوجد طلب قائم برقم '.$open->application_number.' وحالته '.$open->statusLabel().'، راجعه من طلباتي.'
                        : 'يوجد طلب قائم لصاحب الجواز.']);
                }
                if (empty($holder['snapshot']['complete']) || ($holder['snapshot']['nationality'] ?? null) !== 'يمني'
                    || ! empty($holder['prior_passport']) || ! empty($holder['blocked'])) {
                    throw ValidationException::withMessages(['national_id' => 'راجع حالة القيد والجواز السابق والقيود قبل التقديم.']);
                }
                $required = $guardian ? ['personal_photo', 'birth_certificate', 'guardian_id_front', 'guardian_id_back']
                    : ['personal_photo', 'national_id_front', 'national_id_back'];
                if ($guardian && ($holder['has_national_id'] ?? false)) {
                    array_push($required, 'national_id_front', 'national_id_back');
                }
                if ($guardian && ($holder['requires_guardianship_proof'] || $input['guardian_relationship'] === 'legal_guardian'
                    || $guardian['snapshot']['family_role'] !== $input['guardian_relationship'])) {
                    $required[] = 'guardianship_proof';
                }
                foreach ($required as $kind) {
                    if (! isset($files[$kind])) {
                        throw ValidationException::withMessages(['files.'.$kind => 'يرجى إرفاق '.PassportApplication::DOCUMENT_LABELS[$kind].'.']);
                    }
                }
                $reference = 'PASS-'.today()->format('Y').'-'.str_pad((string) (PassportApplication::max('id') + 1), 6, '0', STR_PAD_LEFT);
                while (PassportApplication::where('application_number', $reference)->exists() || CitizenServiceRequest::where('reference', $reference)->exists()) {
                    $reference = 'PASS-'.today()->format('Y').'-'.strtoupper(Str::random(6));
                }
                $request = $citizen->serviceRequests()->create(['reference' => $reference, 'service_code' => self::CODE, 'status' => 'submitted']);
                $request->forceFill([
                    'request_type' => 'issue',
                    'request_data' => [
                        'applicant_name' => $holder['snapshot']['name'] ?? $citizen->name,
                        'phone' => $input['phone'],
                        'office_name' => $office->name,
                    ],
                    'submitted_at' => now(),
                    'declared_at' => now(),
                    'submission_token' => (string) Str::uuid(),
                    'active_request_key' => hash('sha256', $citizen->id.':'.$service->id.':passport:'.$holder['civil_record_id']),
                ])->save();
                $application = PassportApplication::create(Arr::only($input, array_keys(PassportApplication::EDITABLE_FIELDS)) + [
                    'citizen_service_request_id' => $request->id, 'application_number' => $reference, 'applicant_user_id' => $citizen->id,
                    'passport_holder_type' => $input['passport_holder_type'], 'passport_holder_civil_record_id' => $holder['civil_record_id'],
                    'active_holder_key' => 'holder:'.$holder['civil_record_id'], 'holder_civil_snapshot' => $holder['snapshot'],
                    'guardian_user_id' => $guardian ? $citizen->id : null, 'guardian_civil_record_id' => $guardian['civil_record_id'] ?? null,
                    'guardian_civil_snapshot' => $guardian['snapshot'] ?? null, 'guardian_relationship' => $input['guardian_relationship'] ?? null,
                    'guardian_phone' => $input['guardian_phone'] ?? null,
                    'minor_birth_cert_number' => $input['minor_birth_cert_number'] ?? null,
                    'minor_birth_cert_issued_at' => $input['minor_birth_cert_issued_at'] ?? null,
                    'minor_birth_cert_issuer' => $input['minor_birth_cert_issuer'] ?? null,
                    'minor_birth_record_number' => $holder['birth_record_number'] ?? null, 'minor_has_national_id' => $holder['has_national_id'] ?? false,
                    'office_id' => $office->id, 'governorate_id' => $office->governorate_id,
                    'address_governorate_id' => $input['address_governorate_id'] ?? null,
                    'application_status' => Status::Submitted->value, 'payment_status' => 'unpaid',
                    'civil_source' => 'mock_civil_persons', 'civil_verified_at' => now(), 'submitted_at' => now(),
                    'declaration_accepted' => true, 'declared_at' => now(),
                ]);
                $this->attach($application, $citizen, $files, $paths);
                $this->history($application, null, Status::Submitted, $citizen);
                $this->notifications->notifyOfficeEmployees($application, 'passport_submitted', 'submitted', 'طلب جواز جديد', $reference);

                return $application;
            });
        } catch (\Throwable $error) {
            Storage::disk('attachments')->delete($paths);
            throw $error;
        }
    }

    public function attach(PassportApplication $application, User $actor, array $files, array &$paths): void
    {
        foreach ($files as $kind => $file) {
            $metadata = app(ValidateAttachmentFile::class)->inspect($file, ['max_kb' => 2048,
                'allowed_mime_types' => $kind === 'personal_photo' ? ['image/jpeg', 'image/png'] : ['image/jpeg', 'image/png', 'application/pdf']]);
            $path = 'citizen-files/'.Str::uuid().'.'.Arr::pull($metadata, 'extension');
            $paths[] = $path;
            abort_unless(Storage::disk('attachments')->putFileAs('citizen-files', $file, basename($path), ['visibility' => 'private']), 503);
            $request = $application->serviceRequest;
            $attachment = (new CitizenAttachment)->forceFill($metadata + [
                'user_id' => $application->applicant_user_id, 'government_service_id' => $request->government_service_id,
                'citizen_service_request_id' => $request->id, 'document_code' => 'passport_'.$kind,
                'document_name' => PassportApplication::DOCUMENT_LABELS[$kind], 'kind' => $kind === 'personal_photo' ? 'photo' : 'document',
                'storage_path' => $path, 'slot_key' => hash('sha256', (string) Str::uuid()), 'version_token' => (string) Str::uuid(),
                'review_status' => 'pending', 'rules_version' => $request->service_rules_version,
            ]);
            $attachment->save();
            $previous = $application->attachments()->where('document_kind', $kind);
            $version = (int) (clone $previous)->max('version_number') + 1;
            $previous->where('is_current', true)->update(['is_current' => false]);
            $application->attachments()->create(['citizen_attachment_id' => $attachment->id, 'document_kind' => $kind,
                'document_label' => $attachment->document_name, 'version_number' => $version, 'uploaded_by' => $actor->id]);
        }
    }

    public function transition(PassportApplication $application, Status $next, User $actor, ?string $note = null): void
    {
        $previous = $application->statusEnum();
        abort_unless($previous->canTransitionTo($next), 409, 'حالة الطلب الحالية لا تسمح بهذا الإجراء.');
        $application->application_status = $next->value;
        if ($next->isTerminal()) {
            $application->active_holder_key = null;
        }
        $application->save();
        $coreUpdates = ['status' => $next->toCoreStatus()->value, 'updated_at' => now()];
        if ($next->isTerminal()) {
            $coreUpdates['active_request_key'] = null;
        }
        CitizenServiceRequest::whereKey($application->citizen_service_request_id)->update($coreUpdates);
        $this->history($application, $previous, $next, $actor, $note);
    }

    public function reserve(PassportApplication $application, int $scheduleId, User $actor, bool $paid): void
    {
        $schedule = PassportOfficeSchedule::whereKey($scheduleId)->where('office_id', $application->office_id)->lockForUpdate()->firstOrFail();
        abort_unless($schedule->isAvailable(), 409, 'الفترة غير متاحة أو ممتلئة.');
        $schedule->increment('booked_count');
        $appointment = $application->appointments()->create([
            'office_id' => $application->office_id, 'schedule_id' => $schedule->id, 'appointment_date' => $schedule->schedule_date,
            'start_time' => $schedule->start_time, 'end_time' => $schedule->end_time, 'booked_by' => $actor->id,
            'status' => $paid ? 'Appointment Confirmed' : 'Pending Payment', 'confirmed_at' => $paid ? now() : null,
        ]);
        $application->appointment_id = $appointment->id;
    }

    public function confirmPayment(PassportApplication $application): void
    {
        $appointment = $application->appointments()->whereKey($application->appointment_id)->where('status', 'Pending Payment')->lockForUpdate()->firstOrFail();
        $appointment->update(['status' => 'Appointment Confirmed', 'confirmed_at' => now()]);
        $application->forceFill(['payment_status' => 'paid', 'paid_at' => now()]);
        $this->transition($application, Status::Paid, $application->applicant, 'تم تأكيد الدفع الإلكتروني.');
        $this->transition($application, Status::AppointmentConfirmed, $application->applicant, 'تم تثبيت الموعد المبدئي تلقائياً بعد سداد الرسوم.');
        $this->notifications->notifyCitizen($application, 'passport_paid', 'paid:'.$appointment->id, 'تم سداد رسوم الجواز وتأكيد الموعد',
            $appointment->appointment_date->format('Y-m-d').' '.$appointment->start_time.' · '.$application->office->name);
    }

    private function history(PassportApplication $application, ?Status $previous, Status $next, User $actor, ?string $note = null): void
    {
        $application->statusHistory()->create(['from_status' => $previous?->value, 'to_status' => $next->value,
            'actor_id' => $actor->id, 'actor_role' => $actor->role, 'note' => $note, 'occurred_at' => now()]);
        app(AuditTrail::class)->record('passport.status', 'passport_application', $application->id, $actor,
            changes: ['from_status' => $previous?->value, 'to_status' => $next->value]);
    }
}
