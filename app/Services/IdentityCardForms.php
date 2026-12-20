<?php

namespace App\Services;

use App\Enums\ServiceRequestStatus;
use App\Http\Requests\SaveIdentityCardForm;
use App\Models\CitizenAttachment;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\IdentityAdministrativeDecision;
use App\Models\IdentityCardAttestation;
use App\Models\IdentityCardForm;
use App\Models\IdentityCardWitness;
use App\Models\User;
use App\Notifications\CitizenActivity;
use App\Services\Attachments\ValidateAttachmentFile;
use App\Services\Identity\IdentityRenewals;
use App\Services\Oversight\AuditTrail;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class IdentityCardForms
{
    public function create(User $actor): IdentityCardForm
    {
        return DB::transaction(function () use ($actor) {
            $citizen = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            abort_unless($citizen->is_active && $citizen->role === 'citizen', 403);
            $service = GovernmentService::where('code', 'identity-first-issue')->firstOrFail();
            $form = IdentityCardForm::where('user_id', $citizen->id)->where('government_service_id', $service->id)->whereNull('submitted_at')->first();
            if (! $form) {
                $form = new IdentityCardForm;
                $form->forceFill(['user_id' => $citizen->id, 'government_service_id' => $service->id, 'reference' => 'IDFORM-'.Str::ulid(), 'status' => 'draft', 'journey_version' => 1, 'current_step' => 1, 'version' => 1, 'data' => ['applicant_name' => $citizen->name, 'phone' => $citizen->phone]])->save();
            }

            return $form;
        });
    }

    private function locked(User $actor, IdentityCardForm $form): IdentityCardForm
    {
        $citizen = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
        abort_unless($citizen->is_active && $citizen->role === 'citizen' && $form->user_id === $citizen->id, 403);
        GovernmentService::whereKey($form->government_service_id)->lockForUpdate()->firstOrFail();

        return IdentityCardForm::whereKey($form->id)->lockForUpdate()->firstOrFail();
    }

    public function save(User $actor, IdentityCardForm $form, array $input, ?UploadedFile $photo): IdentityCardForm
    {
        $newPath = null;
        $witnessPaths = [];
        try {
            return DB::transaction(function () use ($actor, $form, $input, $photo, &$newPath, &$witnessPaths) {
                $form = $this->locked($actor, $form);
                $correction = $this->authorizedCorrection($form);
                abort_if($form->submitted_at && ! $correction, 409, 'أُرسل الطلب؛ لا يمكن تعديل المسودة.');
                abort_unless($form->version === (int) $input['version'], 409, 'تغيرت المسودة في نافذة أخرى. حدّث الصفحة.');
                $step = (int) $input['step'];
                abort_if($form->isRenewal() && $step !== 4, 409, 'بيانات التجديد تُحدّث من مسار التجديد المخصص فقط.');
                abort_if($step > $form->current_step, 409, 'أكمل المرحلة السابقة أولًا.');
                if ($step <= 5 && (! $form->submitted_at || $correction)) {
                    $attestation = IdentityCardAttestation::where('identity_card_form_id', $form->id)
                        ->where('form_revision', $form->revision)->lockForUpdate()->first();
                    if ($attestation && $attestation->status !== 'cancelled') {
                        $attestation->forceFill(['status' => 'cancelled', 'cancelled_at' => now()])->save();
                        app(AuditTrail::class)->record('identity_attestation_cancelled_after_form_edit', IdentityCardAttestation::class, $attestation->id, $actor,
                            changes: ['status' => 'cancelled', 'action' => 'form_edited']);
                        $form->current_step = min($form->current_step, 6);
                    }
                }
                if ($step === 6 && $input['action'] === 'next' && ! IdentityAttestations::approvedForSubmission($form->attestation)) {
                    throw ValidationException::withMessages(['attestation' => 'يجب اعتماد مصادقة عاقل الحارة في الخطوة السادسة قبل المتابعة.']);
                }
                if ($step <= 3) {
                    $data = $input['data'] ?? [];
                    if ($step === 3 && array_key_exists('neighborhood', $data)) {
                        $data += ['residence_official_id' => null];
                    }
                    $form->data = array_replace($form->data ?? [], $data);
                }
                if ($step === 4 && $photo) {
                    $this->photo($form, $photo, $newPath);
                }
                if ($step === 4 && $input['action'] === 'next' && ! $form->citizen_attachment_id) {
                    throw ValidationException::withMessages(['photo' => 'ارفع الصورة الشخصية قبل المتابعة.']);
                }
                if ($step === 5) {
                    foreach ($input['witnesses'] ?? [] as $index => $data) {
                        $witness = $form->witnesses()->where('position', $index + 1)->first() ?? new IdentityCardWitness;
                        unset($data['issued_at_day'], $data['issued_at_month'], $data['issued_at_year']);
                        $selfie = $data['selfie'] ?? null;
                        unset($data['selfie']);
                        if ($selfie instanceof UploadedFile) {
                            try {
                                $meta = app(ValidateAttachmentFile::class)->inspect($selfie, ['max_kb' => 2048, 'allowed_mime_types' => ['image/jpeg', 'image/png']]);
                            } catch (ValidationException $error) {
                                throw ValidationException::withMessages(['witnesses.'.$index.'.selfie' => $error->errors()['file']]);
                            }
                            Validator::make(['selfie' => $selfie], ['selfie' => ['image', 'dimensions:min_width=600,min_height=600']], ['selfie.dimensions' => 'أبعاد صورة الشاهد يجب ألا تقل عن 600 × 600 بكسل.'])->validate();
                            $oldSelfie = $witness->selfie_path;
                            $path = 'witness-selfies/'.Str::uuid().'.'.$meta['extension'];
                            $witnessPaths[] = $path;
                            $stream = fopen($selfie->getRealPath(), 'rb');
                            try {
                                abort_unless(Storage::disk('attachments')->put($path, $stream, ['visibility' => 'private']), 503);
                            } finally {
                                if (is_resource($stream)) {
                                    fclose($stream);
                                }
                            }
                            $witness->forceFill(['selfie_path' => $path, 'selfie_sha256' => $meta['sha256'], 'selfie_mime' => $meta['mime_type'], 'selfie_size' => $meta['size']]);
                            if ($oldSelfie) {
                                DB::afterCommit(fn () => $this->removeBytes($oldSelfie));
                            }
                        }
                        if ($input['action'] === 'next' && ! $witness->selfieIntact()) {
                            throw ValidationException::withMessages(['witnesses.'.$index.'.selfie' => 'أرفق صورة سلفي واضحة للشاهد وهو يحمل بطاقته الشخصية.']);
                        }
                        if ($correction) {
                            $data = array_merge($data, ['verification_status' => 'not_verified', 'attendance_status' => 'not_recorded', 'reviewed_by' => null, 'reviewed_at' => null, 'review_note' => null]);
                        }
                        $witness->forceFill($data + ['identity_card_form_id' => $form->id, 'position' => $index + 1])->save();
                    }
                }
                $form->current_step = max($form->current_step, $input['action'] === 'next' ? min(7, $step + 1) : $step);
                $form->status = 'awaiting_data';
                $form->version++;
                $form->save();

                return $form;
            });
        } catch (\Throwable $error) {
            if ($newPath) {
                $this->removeBytes($newPath);
            }
            foreach ($witnessPaths as $path) {
                $this->removeBytes($path);
            }
            throw $error;
        }
    }

    private function photo(IdentityCardForm $form, UploadedFile $file, ?string &$newPath): void
    {
        try {
            $metadata = app(ValidateAttachmentFile::class)->inspect($file, ['max_kb' => config('identity_card.photo.max_kb'), 'allowed_mime_types' => ['image/jpeg', 'image/png']]);
        } catch (ValidationException $error) {
            throw ValidationException::withMessages(['photo' => $error->errors()['file'] ?? ['تعذر التحقق من الصورة.']]);
        }
        app(PhotoQuality::class)->inspect($file->getRealPath());
        $extension = $metadata['extension'];
        unset($metadata['extension']);
        $rule = collect($form->service->verification_rules['documents'] ?? [])->firstWhere('kind', 'photo');
        $code = $rule['code'] ?? 'identity_photo';
        $correction = $this->authorizedCorrection($form);
        $requestId = $correction ? $form->citizen_service_request_id : null;
        $slot = CitizenAttachment::slot($form->user_id, $form->government_service_id, $requestId, $code);
        $attachment = $form->photo ?? CitizenAttachment::where('slot_key', $slot)->first() ?? new CitizenAttachment;
        abort_if($attachment->citizen_service_request_id && (! $correction || $attachment->citizen_service_request_id !== $requestId), 409);
        abort_if($attachment->exists && ($attachment->user_id !== $form->user_id || $attachment->government_service_id !== $form->government_service_id), 409);
        $oldPath = $attachment->storage_path;
        $newPath = 'citizen-files/'.Str::uuid().'.'.$extension;
        $stream = fopen($file->getRealPath(), 'rb');
        try {
            abort_unless(Storage::disk('attachments')->put($newPath, $stream, ['visibility' => 'private']), 503);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
        $attachment->forceFill($metadata + ['user_id' => $form->user_id, 'government_service_id' => $form->government_service_id,
            'citizen_service_request_id' => $requestId, 'slot_key' => $slot, 'document_code' => $code,
            'document_name' => $rule['name'] ?? 'الصورة الشخصية لطلب البطاقة', 'kind' => 'photo',
            'rules_version' => $form->service->rules_version, 'storage_path' => $newPath, 'version_token' => (string) Str::uuid(),
            'review_status' => 'pending', 'reviewed_by' => null, 'reviewed_at' => null, 'public_reason' => null, 'expires_at' => null,
        ])->save();
        abort_unless($attachment->intact(), 503);
        $form->citizen_attachment_id = $attachment->id;
        if ($oldPath && $oldPath !== $newPath) {
            DB::afterCommit(fn () => $this->removeBytes($oldPath));
        }
    }

    private function authorizedCorrection(IdentityCardForm $form): bool
    {
        if (! $form->correctionIsOpen()) {
            return false;
        }
        abort_unless($form->application && in_array($form->application->status, ['submitted', 'under_review', 'requires_correction', 'accepted', 'approved'], true), 409, 'الطلب مغلق ولا يمكن تعديل استمارته.');
        abort_unless($form->citizen_service_request_id && IdentityAdministrativeDecision::where('identity_card_form_id', $form->id)
            ->where('form_revision', $form->revision)->where('action', 'correction_required')->exists(), 409);

        return true;
    }

    private function removeBytes(string $path): void
    {
        try {
            Storage::disk('attachments')->delete($path);
        } catch (\Throwable) {
            try {
                Log::warning('identity_photo_cleanup_deferred');
            } catch (\Throwable) {
            }
        }
    }

    public function reviewFingerprint(User $actor, IdentityCardForm $form): string
    {
        return hash('sha256', json_encode([
            'owner' => $actor->id, 'form' => $form->id, 'version' => $form->version,
            'renewal' => $form->isRenewal() ? app(IdentityRenewals::class)->fingerprint($form) : null,
            'photo' => $form->photo?->only(['id', 'version_token', 'sha256', 'review_status', 'rules_version']),
            'witnesses' => $form->witnesses()->orderBy('position')->get()->map(fn ($witness) => $witness->only(['id', 'name', 'document_type', 'document_number', 'issued_place', 'issued_at', 'employer', 'work_address', 'phone', 'address', 'nearby_landmark', 'selfie_sha256']))->all(),
            'attestation' => $form->attestation?->only(['id', 'form_revision', 'status', 'verified_at', 'verification_source']),
            'service' => $form->service->submissionFingerprint(),
            'citizen' => ServiceRequestSubmission::citizenFingerprint($actor),
        ], JSON_THROW_ON_ERROR));
    }

    public function submit(User $actor, IdentityCardForm $form, int $version, ?array $review): IdentityCardForm
    {
        return DB::transaction(function () use ($actor, $form, $version, $review) {
            $form = $this->locked($actor, $form);
            // A repeated confirmation returns the same request; never creates a new reference.
            if ($form->submitted_at && ! $form->correctionIsOpen()) {
                return $form;
            }
            $correction = $this->authorizedCorrection($form);
            if ($form->version !== $version) {
                throw ValidationException::withMessages(['version' => 'تغيّرت الاستمارة منذ فتح المراجعة. حدّث الملخص ثم أعد التقديم.']);
            }
            if (! $review || ($review['expires_at'] ?? 0) < now()->timestamp
                || ! isset($review['fingerprint'])
                || ! hash_equals($review['fingerprint'], $this->reviewFingerprint($actor->fresh(), $form))) {
                throw ValidationException::withMessages(['review_token' => 'تغيرت الصورة أو البيانات أو إعدادات الخدمة، أو انتهت صلاحية الملخص. افتح مرحلة المراجعة مجددًا قبل الإرسال.']);
            }
            if ($form->current_step !== 7) {
                throw ValidationException::withMessages(['submission' => 'لا يمكن تقديم الطلب قبل إكمال الخطوات السابقة ومصادقة العاقل. افتح الخطوة المتاحة وأكملها أولًا.']);
            }
            if (! $form->isRenewal() && ! IdentityAttestations::approvedForSubmission($form->attestation)) {
                throw ValidationException::withMessages(['attestation' => 'يلزم اعتماد مصادقة عاقل الحارة في الخطوة السادسة قبل تقديم الطلب.']);
            }
            if ($actor->needsCitizenActivation()) {
                throw ValidationException::withMessages([
                    'service' => 'لا يمكن تقديم الطلب قبل اكتمال تفعيل الحساب وتأكيد الهوية. حالة الحساب الحالية: '.$actor->accountStatusLabel().'.',
                ]);
            }
            Gate::forUser($actor)->authorize('create', CitizenServiceRequest::class);
            $witnesses = $form->witnesses->map(fn ($witness) => $witness->only(['name', 'document_type', 'document_number', 'issued_place', 'issued_at', 'employer', 'work_address', 'phone', 'address']))->all();
            foreach ($witnesses as &$witness) {
                $witness['issued_at'] = $witness['issued_at']?->format('Y-m-d');
            }
            unset($witness);
            if ($form->isRenewal()) {
                app(IdentityRenewals::class)->assertReady($form);
            } else {
                Validator::make(['data' => $form->data, 'witnesses' => $witnesses], SaveIdentityCardForm::dataRules() + SaveIdentityCardForm::witnessRules(true), SaveIdentityCardForm::validationMessages())->validate();
            }
            if (! $form->isRenewal()) {
                $locationErrors = app(ResidenceLocations::class)->errors($form->data ?? []);
                $locationErrors += app(ResidencePhones::class)->errors($form->data ?? [], $witnesses);
                if ($locationErrors) {
                    throw ValidationException::withMessages($locationErrors);
                }
            }
            foreach ($form->witnesses as $witness) {
                if (! $witness->selfieIntact()) {
                    throw ValidationException::withMessages(['witnesses.'.($witness->position - 1).'.selfie' => 'صورة الشاهد مفقودة أو غير سليمة؛ عد إلى خطوة الشاهدين وأرفقها.']);
                }
            }
            $photo = $form->photo;
            if (! $photo || ! $photo->intact() || in_array($photo->review_status, ['rejected', 'replacement_required'], true)) {
                throw ValidationException::withMessages(['photo' => 'الصورة مفقودة أو مرفوضة؛ عد لمرحلة الصورة واستبدلها.']);
            }
            $dimensions = @getimagesize(Storage::disk('attachments')->path($photo->storage_path));
            if (! $dimensions || $photo->size > config('identity_card.photo.max_kb') * 1024
                || $dimensions[0] < config('identity_card.photo.min_width') || $dimensions[1] < config('identity_card.photo.min_height')
                || ! in_array($photo->mime_type, ['image/jpeg', 'image/png'], true)) {
                throw ValidationException::withMessages(['photo' => 'الصورة الحالية لا تستوفي الحجم أو الأبعاد أو الصيغة المطلوبة؛ عد لمرحلة الصورة واستبدلها.']);
            }
            app(PhotoQuality::class)->inspect(Storage::disk('attachments')->path($photo->storage_path));
            $firstIssue = ! $form->isRenewal();
            if ($firstIssue) {
                $copy = ['attachment_id' => $photo->id, 'width_cm' => 4, 'height_cm' => 6];
                $form->data = array_replace($form->data ?? [], ['photo_print_copies' => [$copy, $copy]]);
            }
            if ($correction) {
                $application = CitizenServiceRequest::whereKey($form->citizen_service_request_id)->lockForUpdate()->firstOrFail();
                abort_unless($application->user_id === $actor->id && $application->government_service_id === $form->government_service_id
                    && in_array($application->status, ['submitted', 'under_review', 'requires_correction', 'accepted', 'approved'], true), 409);
                abort_unless($photo->user_id === $form->user_id && $photo->government_service_id === $form->government_service_id
                    && $photo->citizen_service_request_id === $application->id, 409);
                $form->forceFill(['status' => $form->isRenewal() ? 'pending_photo_review' : 'pending_attestation', 'correction_opened_at' => null, 'declared_at' => now(),
                    'resubmitted_at' => now(), 'current_step' => 7, 'version' => $form->version + 1])->save();
                if ($form->journey_version === 1) {
                    abort_unless($application->status === 'requires_correction' && ! $application->issuedDocument()->exists(), 409);
                    $responses = $application->deficiencies()->where('status', '!=', 'resolved')->get()->mapWithKeys(fn ($row) => [$row->id => 'تم استكمال استمارة الهوية وإعادة المصادقة عليها.'])->all();
                    $context = ['responses' => $responses];
                    if ($form->isRenewal()) {
                        $allowed = $application->deficiencies()->where('status', '!=', 'resolved')->where('target_type', 'field')->pluck('target_key')->all();
                        $context['data'] = array_intersect_key($form->data, array_flip($allowed));
                    }
                    $application->transitionTo(ServiceRequestStatus::Submitted, $actor, null, $context);
                }
                app(AuditTrail::class)->record('identity_correction_resubmitted', IdentityCardForm::class, $form->id, $actor,
                    changes: ['changed_fields' => ['data', 'witnesses', 'citizen_attachment_id', 'declared_at', 'resubmitted_at'], 'status' => $form->status]);
                $actor->notifyNow(new CitizenActivity('identity-correction:'.$form->id.':'.$form->revision.':resubmitted', [
                    'kind' => 'request_activity', 'title' => 'تم إرسال التصحيح', 'body' => 'تم إرسال الاستمارة المصححة للمصادقة والمراجعة.',
                    'request_reference' => $application->reference, 'occurred_at' => now()->toIso8601String(),
                ], $application->id));

                return $form;
            }
            $submission = app(ServiceRequestSubmission::class);
            try {
                $preview = $submission->preview($actor, $form->service, [
                    'data' => Arr::except($form->data, ['residence_official_id', 'photo_print_copies', 'renewal_card_sides']),
                ], firstIssueIntake: $firstIssue, identityRenewalIntake: $form->isRenewal());
            } catch (ValidationException $exception) {
                if (! array_key_exists('service', $exception->errors())) {
                    throw $exception;
                }

                throw ValidationException::withMessages([
                    ...$exception->errors(),
                    'submission' => 'اكتملت الاستمارة وحُفظت كمسودة، لكن لم يُنشأ طلب بعد. أسباب أهلية الخدمة أدناه تحتاج مراجعة وتوثيقًا من الجهة المختصة؛ لا تحتاج إلى إعادة إدخال بيانات الاستمارة.',
                ]);
            }
            $application = $submission->submit($actor, $form->service, 'identity-form-'.$form->id, $preview, $form);
            $form->forceFill(['citizen_service_request_id' => $application->id, 'status' => 'pending_photo_review', 'declared_at' => now(), 'submitted_at' => now(), 'current_step' => 7, 'version' => $form->version + 1])->save();

            return $form;
        });
    }
}
