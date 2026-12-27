<?php

namespace App\Services;

use App\Http\Requests\PreviewServiceRequest;
use App\Models\BirthCertificateDraft;
use App\Models\BirthCertificateWitness;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\IdentityCardForm;
use App\Models\LostCardCase;
use App\Models\User;
use App\Services\Attachments\AttachmentSubmission;
use App\Services\BirthCertificate\BirthCertificateWitnessService;
use App\Services\BirthCertificate\ParentCivilLookup;
use App\Services\Notifications\CitizenUpdates;
use App\Services\Notifications\OperationalNotifications;
use App\Services\Operations\RequestCharges;
use App\Services\Registration\MockCivilSystems;
use App\Services\Requirements\EligibilityResult;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ServiceRequestSubmission
{
    public function __construct(private ServiceEligibility $eligibility, private AttachmentSubmission $attachments) {}

    public static function citizenFingerprint(User $citizen): string
    {
        $data = $citizen->only(['name', 'username', 'email', 'phone']);
        if ($citizen->registration_status !== null) {
            $data += $citizen->only(['national_id', 'registration_status', 'identity_path', 'account_activated_at', 'identity_verified_at']);
        }

        return hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
    }

    public function preview(User $citizen, GovernmentService $service, array $payload, bool $firstIssueIntake = false, bool $identityRenewalIntake = false, bool $identityLostIntake = false): array
    {
        Gate::forUser($citizen)->authorize('create', CitizenServiceRequest::class);
        $this->assertEligible($citizen, $service, $firstIssueIntake, $identityRenewalIntake, $identityLostIntake);
        $payload = Validator::make($payload, PreviewServiceRequest::payloadRules($service))->validate();
        if ($service->code === 'birth-certificate-first-issue') {
            $parentLookup = app(ParentCivilLookup::class);
            if ($parentLookup->shouldEnforce()) {
                $verified = $parentLookup->enforceAuthoritativeParents($payload['data'] ?? []);
                $payload['data'] = $verified['data'];
                $payload['parent_snapshots'] = $verified['parent_snapshots'];
            }
        }
        if (DocumentRenewal::applies($service)) {
            app(DocumentRenewal::class)->selected($citizen, $service, data_get($payload, 'data.previous_document_id'));
        }

        return [
            'user_id' => $citizen->id, 'service_id' => $service->id,
            'service_fingerprint' => $service->submissionFingerprint(),
            'citizen_fingerprint' => self::citizenFingerprint($citizen),
            'attachments_fingerprint' => $this->attachments->fingerprint($citizen, $service),
            'payload' => $payload, 'expires_at' => now()->addMinutes(30)->timestamp,
        ];
    }

    public function assertEligible(User $citizen, GovernmentService $service, bool $firstIssueIntake = false, bool $identityRenewalIntake = false, bool $identityLostIntake = false): EligibilityResult
    {
        $report = $this->eligibility->evaluate($citizen, $service, firstIssueIntake: $firstIssueIntake && $service->code === 'identity-first-issue',
            identityRenewalIntake: $identityRenewalIntake, identityLostIntake: $identityLostIntake);
        $this->eligibility->audit($report, $citizen, $service);
        if (! $report->eligible()) {
            throw ValidationException::withMessages(['service' => $report->reasons()]);
        }

        return $report;
    }

    public function assertCurrentPreview(User $citizen, GovernmentService $service, ?array $preview): void
    {
        abort_unless($preview && $preview['user_id'] === $citizen->id && $preview['service_id'] === $service->id, 404);
        abort_if($preview['expires_at'] < now()->timestamp, 410, 'انتهت صلاحية الملخص. راجع الطلب من جديد.');
        if (! hash_equals($preview['service_fingerprint'], $service->submissionFingerprint()) || ! hash_equals($preview['citizen_fingerprint'], self::citizenFingerprint($citizen))) {
            throw ValidationException::withMessages(['preview_token' => 'تغيرت بيانات المواطن أو الخدمة منذ المراجعة. أنشئ ملخصًا جديدًا قبل الإرسال.']);
        }
        if (! isset($preview['attachments_fingerprint']) || ! hash_equals($preview['attachments_fingerprint'], $this->attachments->fingerprint($citizen, $service))) {
            throw ValidationException::withMessages(['preview_token' => 'تغيرت المرفقات منذ المعاينة. راجع الملخص الجديد قبل التأكيد.']);
        }
    }

    /** Only called after server-side declaration validation; no browser payload is stored here. */
    public function submit(User $actor, GovernmentService $service, string $token, ?array $preview, ?IdentityCardForm $identityForm = null): CitizenServiceRequest
    {
        Gate::forUser($actor)->authorize('create', CitizenServiceRequest::class);
        try {
            return DB::transaction(function () use ($actor, $service, $token, $preview, $identityForm) {
                // Fixed lock order serializes all submissions for one citizen, including legacy aliases.
                $citizen = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
                Gate::forUser($citizen)->authorize('create', CitizenServiceRequest::class);
                $service = GovernmentService::whereKey($service->id)->lockForUpdate()->firstOrFail();
                if ($service->code === 'passport-first-issue' && MockCivilSystems::enabled()) {
                    throw ValidationException::withMessages(['service' => 'استخدم استمارة إصدار جواز السفر المخصصة.']);
                }
                $existing = $citizen->serviceRequests()->where('submission_token', $token)->first();
                if ($existing) {
                    abort_unless($existing->government_service_id === $service->id, 404);

                    return $existing;
                }
                if ($service->code === LostCardWorkflow::SERVICE && LostCardWorkflow::enabled()) {
                    $case = LostCardCase::where('user_id', $citizen->id)->where('submission_token', $token)->first();
                    if (! $case || ! ($identityForm?->isLostReplacement() ? $case->confirmedForReplacement() : $case->ready())) {
                        throw ValidationException::withMessages(['service' => 'يلزم استكمال بلاغ الفقدان وتأكيد النشر عبر خدمة «فقدت بطاقتي».']);
                    }
                }
                $this->assertCurrentPreview($citizen, $service, $preview);
                $firstIssueIntake = $identityForm && $service->code === 'identity-first-issue';
                $report = $this->assertEligible($citizen, $service, $firstIssueIntake, $identityForm?->isRenewal() ?? false, $identityForm?->isLostReplacement() ?? false);
                $payload = Validator::make($preview['payload'], PreviewServiceRequest::payloadRules($service))->validate();
                $requestData = $payload['data'] ?? [];
                $draftWitnesses = collect();
                if ($service->code === 'birth-certificate-first-issue') {
                    $parentLookup = app(ParentCivilLookup::class);
                    if ($parentLookup->shouldEnforce()) {
                        $verified = $parentLookup->enforceAuthoritativeParents($requestData);
                        $requestData = $verified['data'];
                        $requestData['parent_snapshots'] = $verified['parent_snapshots'];

                        $draft = BirthCertificateDraft::where('user_id', $citizen->id)
                            ->where('government_service_id', $service->id)
                            ->lockForUpdate()
                            ->first();
                        $draftWitnesses = $draft
                            ? BirthCertificateWitness::where('birth_certificate_draft_id', $draft->id)
                                ->where('user_id', $citizen->id)
                                ->orderBy('position')
                                ->lockForUpdate()
                                ->get()
                            : collect();

                        $witnessService = app(BirthCertificateWitnessService::class);
                        $seenPersons = [];
                        $witnessSnapshots = [];
                        foreach ($draftWitnesses as $witness) {
                            if (! $witness->selfieIntact()) {
                                throw ValidationException::withMessages([
                                    'witness' => 'صورة الشاهد غير سليمة أو مفقودة؛ أعد رفع صورة الشاهد قبل التقديم.',
                                ]);
                            }
                            $wRecord = $witnessService->lookupByNationalId($citizen, $witness->national_id, $seenPersons);
                            $seenPersons[] = $wRecord['person_id'];
                            $witnessSnapshots[] = [
                                'position' => $witness->position,
                                'person_id' => $wRecord['person_id'],
                                'national_id' => $wRecord['national_id'],
                                'name' => $wRecord['name'],
                                'document_type' => $wRecord['document_type'],
                                'document_number' => $wRecord['document_number'],
                                'issued_place' => $wRecord['issued_place'],
                                'issued_at' => $wRecord['issued_at'],
                            ];
                        }
                        if ($witnessSnapshots !== []) {
                            $requestData['witness_snapshots'] = $witnessSnapshots;
                        }
                    }
                }
                if (DocumentRenewal::applies($service)) {
                    app(DocumentRenewal::class)->selected($citizen, $service, data_get($payload, 'data.previous_document_id'));
                }
                $request = $citizen->serviceRequests()->make(['reference' => 'REQ-'.Str::ulid(), 'service_code' => $service->code, 'status' => 'submitted']);
                $request->forceFill([
                    'request_type' => $service->operation, 'request_data' => $requestData,
                    'notes' => $payload['notes'] ?? null, 'declared_at' => now(), 'submitted_at' => now(),
                    'submission_token' => $token, 'active_request_key' => CitizenServiceRequest::activeKey($citizen->id, $service->id, $service->operation),
                    'requirements_result' => $report->toArray(), 'requirements_checked_at' => now(),
                ])->save();

                // Atomically transfer draft witnesses to the submitted request & clear draft link
                foreach ($draftWitnesses as $witness) {
                    $witness->forceFill([
                        'citizen_service_request_id' => $request->id,
                        'birth_certificate_draft_id' => null,
                    ])->save();
                }

                if ($identityForm) {
                    abort_unless($identityForm->user_id === $citizen->id && $identityForm->government_service_id === $service->id && ! $identityForm->citizen_service_request_id, 409);
                    $identityForm->forceFill(['citizen_service_request_id' => $request->id])->save();
                }
                if ($firstIssueIntake || ($identityForm?->isLostReplacement() ?? false)) {
                    abort_unless($identityForm->citizen_attachment_id, 409);
                    $this->attachments->bind($citizen, $service, $request, $identityForm->citizen_attachment_id);
                    abort_unless($request->attachments()->whereKey($identityForm->citizen_attachment_id)->exists(), 409);
                } else {
                    $this->attachments->bind($citizen, $service, $request);
                }
                app(RequestCharges::class)->ensure($request);
                app(CitizenUpdates::class)->submitted($request);
                app(OperationalNotifications::class)->requestSubmitted($request);

                return $request;
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            // Unique indexes are a second line of defense, including unsupported lock drivers.
            $existing = $actor->serviceRequests()->where('submission_token', $token)->where('government_service_id', $service->id)->first();
            if ($existing) {
                return $existing;
            }
            throw ValidationException::withMessages(['service' => 'تعذر إنشاء طلب جديد؛ قد يوجد طلب قائم أو إرسال متزامن. راجع طلباتك قبل المحاولة مجددًا.']);
        }
    }
}
