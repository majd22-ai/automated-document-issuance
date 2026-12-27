<?php

namespace App\Services\Review;

use App\Models\BirthCertificateWitness;
use App\Models\CitizenServiceRequest;
use App\Services\Identity\IdentityJourney;
use App\Services\Identity\InitialIdentityReview;

class ReviewSnapshot
{
    public function fingerprint(CitizenServiceRequest $request): string
    {
        $request = $request->fresh();
        $citizen = $request->citizen?->only(['name', 'username', 'email', 'phone', 'role', 'is_active']);
        if ($citizen && $request->citizen->registration_status !== null) {
            $citizen += $request->citizen->only(['national_id', 'registration_status', 'identity_path', 'account_activated_at', 'identity_verified_at']);
        }
        $values = [
            $request->only(['id', 'status', 'review_version', 'assigned_to', 'request_data', 'notes', 'service_snapshot']),
            $citizen,
            $request->citizen?->documents()->orderBy('id')->get()->toArray(),
            $request->service?->submissionFingerprint(),
            $request->service?->assessments()->where('user_id', $request->user_id)->first()?->getAttributes(),
            $request->attachments()->orderBy('id')->get()->map(fn ($file) => $file->getAttributes())->all(),
            $request->appointments()->with('slot')->orderBy('id')->get()->toArray(),
            $request->examinations()->orderBy('id')->get()->map(fn ($exam) => $exam->getAttributes())->all(),
            $request->charge()->with('payment')->first()?->toArray(),
            $request->deficiencies()->orderBy('id')->get()->toArray(),
            $request->integrationAttempts()->orderBy('id')->get()->map(fn ($attempt) => $attempt->getAttributes())->all(),
        ];
        if (IdentityJourney::applies($request)) {
            $form = $request->identityCardForm;
            $values[] = [$form->getAttributes(), $form->visitEvidence()->get()->toArray(), $form->operations()->get()->toArray(),
                $form->administrativeDecisions()->get()->toArray(), $request->charge?->postalCollection?->toArray()];
            $values[] = collect(app(InitialIdentityReview::class)->tasks($form))
                ->map(fn ($task) => [$task['fingerprint'], $task['approved'], $task['decision']?->id])->all();
        }
        if ($request->service_code === 'birth-certificate-first-issue') {
            $values[] = BirthCertificateWitness::where('citizen_service_request_id', $request->id)
                ->orderBy('position')
                ->get(['id', 'position', 'person_id', 'national_id', 'name', 'document_type', 'document_number', 'issued_place', 'issued_at', 'selfie_sha256', 'selfie_size'])
                ->toArray();
        }

        // Only the digest leaves this service; raw values and private notes never enter Logs.
        return hash('sha256', json_encode($values, JSON_THROW_ON_ERROR));
    }
}
