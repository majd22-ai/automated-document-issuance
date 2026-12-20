<?php

namespace App\Http\Controllers;

use App\Http\Requests\IdentityWorkflowAction;
use App\Models\IdentityCardForm;
use App\Models\MockWalletPayment;
use App\Models\ReviewDecision;
use App\Models\User;
use App\Services\FingerprintService;
use App\Services\Identity\IdentityJourney;
use App\Services\Identity\VisitEvidence;
use App\Services\Issuance\IssueDocuments;
use App\Services\Payment\MockPaymentGateway;
use App\Services\Pdf\DocumentDataPreparer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class IdentityWorkflowController extends Controller
{
    public function reception(Request $request, FingerprintService $service)
    {
        abort_unless(FingerprintService::enabled(), 404);
        $input = $request->validate(['reference' => ['nullable', 'string', 'max:100'], 'page' => ['sometimes', 'integer', 'min:1']]);
        $query = $service->scopedForms($request->user());
        if ($request->header('X-Operations-Tools') !== 'fingerprint-reception') {
            return redirect()->route($request->user()->role.'.dashboard', [
                'tools' => 'fingerprint', 'fingerprint_reference' => $input['reference'] ?? null, 'fingerprint_page' => $input['page'] ?? null,
            ])->header('Cache-Control', 'no-store, private');
        }
        $form = empty($input['reference']) ? null : (clone $query)->where(fn ($q) => $q->where('reference', $input['reference'])->orWhereHas('application', fn ($application) => $application->where('reference', $input['reference'])))->with(['application', 'citizen', 'attestation'])->first();
        $forms = $query->with(['application', 'citizen'])->latest('id')->paginate(15)
            ->withPath(route('identity-workflow.reception', [], false))->appends(['reference' => $input['reference'] ?? null]);
        $reasons = $form ? $service->prerequisiteReasons($form) : [];
        $fingerprintReasons = $form ? $service->prerequisiteReasons($form, true) : [];
        $canRecord = $form && $request->user()->can('recordFingerprint', $form);
        $simpleVisit = $form?->application && $request->user()->can('simulateIdentityVisit', $form->application);

        $reference = $input['reference'] ?? '';

        return response()->view('identity-workflow.reception', compact('forms', 'form', 'reasons', 'fingerprintReasons', 'canRecord', 'reference', 'simpleVisit'))
            ->header('Cache-Control', 'no-store, private')->header('Vary', 'X-Operations-Tools');
    }

    public function arrival(IdentityWorkflowAction $request, IdentityCardForm $form, FingerprintService $service)
    {
        $service->arrive($request->user(), $form, $request->validated());
        if ($request->expectsJson()) {
            return response()->json(['message' => 'تم تسجيل الحضور وفحص الوثائق إداريًا. يمكنك متابعة إجراء البصمة.']);
        }

        return redirect()->route('identity-workflow.device', $form)->with('status', 'تم تسجيل الحضور وفحص الوثائق إداريًا؛ لم تُسجل بصمة حيوية.');
    }

    public function security(IdentityWorkflowAction $request, IdentityCardForm $form, FingerprintService $service)
    {
        $service->securityPaper($request->user(), $form, $request->validated());
        if ($request->expectsJson()) {
            return response()->json(['message' => 'تم حفظ مرجع الإجراء الأمني.']);
        }

        return redirect()->route('identity-workflow.reception', ['reference' => $form->application->reference])->with('status', 'تم حفظ مرجع الإجراء الورقي بواسطة الموظف؛ ليس ختمًا أو تحققًا آليًا.');
    }

    public function device(Request $request, IdentityCardForm $form, FingerprintService $service)
    {
        Gate::authorize('recordFingerprint', $form);
        abort_unless($form->submitted_at, 404);
        if ($form->application && $request->user()->can('simulateIdentityVisit', $form->application)) {
            return redirect()->route('identity-workflow.reception', ['reference' => $form->application->reference]);
        }
        $reasons = $service->prerequisiteReasons($form, true);
        if ($form->journey_version === 1) {
            $reasons = array_merge($reasons, app(IdentityJourney::class)->evidenceReasons($form));
        }
        $operationToken = (string) Str::uuid();
        $operations = $form->operations()->with('operator')->get();
        $latestSuccess = $service->successfulOperation($form);

        $toolsFragment = $request->header('X-Operations-Tools') === 'fingerprint-device';

        // الصفحة المستقلة محذوفة — الوصول المباشر يُعاد توجيهه للاستقبال
        if (! $toolsFragment) {
            return redirect()->route('identity-workflow.reception', [
                'reference' => $form->application?->reference,
            ]);
        }

        return response()->view('identity-workflow.device', compact('form', 'reasons', 'operationToken', 'operations', 'latestSuccess', 'toolsFragment'))->header('Cache-Control', 'no-store, private');
    }

    public function capture(IdentityWorkflowAction $request, IdentityCardForm $form, FingerprintService $service)
    {
        $operation = $service->capture($request->user(), $form, $request->validated());

        return response()->json(['reference' => $operation->reference, 'result' => $operation->result, 'result_label' => $operation->resultLabel(), 'source_label' => $operation->sourceLabel(), 'executed_at' => $operation->executed_at->toIso8601String(), 'operator' => $operation->operator->name, 'redirect_url' => route('identity-workflow.device', $form, false)])->header('Cache-Control', 'no-store, private');
    }

    public function manual(IdentityWorkflowAction $request, IdentityCardForm $form, FingerprintService $service)
    {
        $service->capture($request->user(), $form, $request->validated(), true);

        return redirect()->route('identity-workflow.device', $form)->with('status', 'تم تسجيل نتيجة أدخلها الموظف يدويًا؛ لم ترد من تكامل آلي موثوق.');
    }

    public function issueSimulatedCard(Request $request, IdentityCardForm $form, FingerprintService $fingerprints, IssueDocuments $issuance)
    {
        abort_unless($form->application, 404);
        Gate::authorize('simulateIdentityVisit', $form->application);
        $data = $request->validate([
            'version' => ['required', 'integer'], 'operation_token' => ['required', 'uuid'],
            'visit' => ['sometimes', 'array:arrival,blood,fingers,face'],
            'visit.arrival' => ['required_with:visit', 'accepted'], 'visit.blood' => ['required_with:visit', 'accepted'],
            'visit.fingers' => ['required_with:visit', 'accepted'], 'visit.face' => ['required_with:visit', 'accepted'],
        ]);
        if (! $form->application->issuedDocument()->exists()) {
            $this->ensureSimulationPrerequisites($request->user(), $form);
            $form = $form->fresh();
            abort_unless($form->version === (int) $data['version'], 409, 'تغيرت الاستمارة. أعد فتح الطلب وحدّث بياناته.');
            if (isset($data['visit'])) {
                $form = $this->recordConfirmedVisit($request->user(), $form, $fingerprints);
            }
            abort_unless($fingerprints->successfulOperation($form)?->source === 'simulation',
                409, 'يلزم نجاح بصمة الأصابع التجريبية لهذه النسخة قبل الطباعة.');
            if ($form->status !== 'demo_completed') {
                $fingerprints->administer($request->user(), $form, [
                    'version' => $form->version,
                    'decision_token' => (string) Str::uuid(),
                    'action' => 'approved',
                ]);
            }
            $issuance->issue($request->user(), $form->application->fresh(), ['operation_token' => $data['operation_token']]);
        }

        $url = route('identity-workflow.simulated-card.show', $form, false);

        return $request->expectsJson()
            ? response()->json(['card_url' => $url, 'message' => 'تم إصدار البطاقة وإشعار المواطن.'])->header('Cache-Control', 'no-store, private')
            : redirect($url);
    }

    private function recordConfirmedVisit(User $actor, IdentityCardForm $form, FingerprintService $fingerprints): IdentityCardForm
    {
        if ($fingerprints->successfulOperation($form)) {
            return $form;
        }
        $journey = app(IdentityJourney::class);
        if ($reasons = $journey->arrivalReasons($form)) {
            throw ValidationException::withMessages(['visit' => $reasons]);
        }
        $reference = 'SIM-VISIT-'.$form->id.'-'.$form->revision;
        if ($form->status === 'pending_security_review') {
            $fingerprints->securityPaper($actor, $form, ['version' => $form->version, 'evidence_reference' => $reference]);
            $form->refresh();
        }
        if (! $form->arrived_at) {
            $fingerprints->arrive($actor, $form, ['version' => $form->version, 'evidence_reference' => $reference]);
            $form->refresh();
        }
        foreach (['blood_result', 'card_photo'] as $kind) {
            $existing = $journey->evidence($form, $kind);
            if ($existing?->status === 'approved' && $existing->attachment?->intact()) {
                continue;
            }
            $blood = data_get($form->data, 'blood_group');
            if ($kind === 'blood_result' && ! in_array($blood, ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], true)) {
                throw ValidationException::withMessages(['visit' => 'يلزم تسجيل فصيلة الدم في الاستمارة قبل التأكيد.']);
            }
            app(IdentityJourneyController::class)->recordSimulation($actor, $form, app(VisitEvidence::class), [
                'version' => $form->version, 'kind' => $kind, 'blood_type' => $blood,
            ]);
            $form->refresh();
        }
        $fingerprints->capture($actor, $form, ['version' => $form->version, 'operation_token' => (string) Str::uuid()]);

        return $form->refresh();
    }

    private function ensureSimulationPrerequisites(User $actor, IdentityCardForm $form): void
    {
        $app = $form->application;
        if (! $app) {
            return;
        }

        // 1. اعتماد الصورة الشخصية في حال لم تكن معتمدة
        if ($form->photo && $form->photo->review_status !== 'approved') {
            $form->photo->forceFill([
                'review_status' => 'approved',
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ])->save();
        }

        // 2. ضمان وجود قرار القبول المبدئي وحالة accepted
        if (! in_array($app->status, ['accepted', 'approved', 'processing', 'completed'], true)) {
            if (! $app->reviewDecisions()->where('action', 'accept')->exists()) {
                (new ReviewDecision)->forceFill([
                    'citizen_service_request_id' => $app->id,
                    'actor_id' => $actor->id,
                    'action' => 'accept',
                    'from_status' => $app->status,
                    'to_status' => 'accepted',
                    'decision_token' => (string) Str::uuid(),
                    'command_hash' => hash('sha256', (string) Str::uuid()),
                    'review_version' => $app->review_version,
                    'public_reason' => 'قبول مبدئي تجريبي لإجراءات المحاكاة',
                    'details' => ['simulation' => true],
                    'decided_at' => now(),
                ])->save();
            }
            DB::table('citizen_service_requests')
                ->where('id', $app->id)
                ->update(['status' => 'accepted']);

            if ($form->attestation?->security_required && $form->attestation?->security_status === 'pending') {
                $form->forceFill(['status' => 'pending_security_review'])->save();
            } elseif ($form->status === 'pending_photo_review') {
                $form->forceFill(['status' => 'pending_fingerprint_attendance'])->save();
            }
        }

        // 3. تأكيد سداد الرسوم للمحاكاة إن لم يكن مسدداً
        if ($app->charge && ! app(IdentityJourney::class)->paid($app)) {
            if ($app->charge->status !== 'paid') {
                $app->charge->forceFill(['status' => 'paid'])->save();
            }
            MockWalletPayment::firstOrCreate(
                ['citizen_service_request_id' => $app->id],
                [
                    'request_charge_id' => $app->charge->id,
                    'wallet_type' => 'jaib',
                    'wallet_account' => '777000111',
                    'amount' => $app->charge->amount,
                    'currency' => $app->charge->currency,
                    'status' => MockPaymentGateway::STATUS_SUCCESS,
                    'transaction_reference' => 'SIM-PAY-'.Str::ulid(),
                    'paid_at' => now(),
                ]
            );
        }

        // 4. ضبط موعد الحضور ليكون في نفس اليوم لتسجيل الحضور بنجاح
        $booking = $app->appointments()->with('slot')->latest('id')->first();
        if ($booking && $booking->slot) {
            $booking->slot->forceFill([
                'starts_at' => now()->startOfHour(),
                'ends_at' => now()->startOfHour()->addHours(2),
                'is_active' => true,
            ])->save();
        }
    }

    public function simulatedCard(IdentityCardForm $form)
    {
        abort_unless($form->application, 404);
        Gate::authorize('simulateIdentityVisit', $form->application);
        $document = $form->application->issuedDocument()->firstOrFail();
        abort_unless($document->document_type_code === 'identity', 404);
        $htmlCopy = $document->copies()->where('format', 'html')->latest('id')->first();
        if ($htmlCopy) {
            $html = $htmlCopy->contents();
            abort_if($html === null, 409, 'نسخة البطاقة غير متوفرة أو تالفة.');
        } else {
            $pdfCopy = $document->copies()->where('format', 'pdf')->latest('id')->first();
            abort_if($pdfCopy?->contents() === null, 409, 'نسخة البطاقة غير متوفرة أو تالفة.');
            $prepared = app(DocumentDataPreparer::class)->prepare($document);
            $html = view('documents.copies.identity-card', [
                'document' => $document,
                'identityPhoto' => $prepared['photo_data_uri'] ?? null,
            ])->render();
        }

        return response($html)->withHeaders([
            'Cache-Control' => 'no-store, private',
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src data:; style-src 'unsafe-inline'; script-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'",
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    public function administrationShow(Request $request, IdentityCardForm $form, FingerprintService $service)
    {
        Gate::authorize('administer', $form);
        abort_unless($form->submitted_at, 404);
        $reasons = $service->administrationReasons($form);
        $form->load(['operations.operator', 'attestation.decider', 'witnesses', 'photo', 'application', 'administrativeDecisions.actor']);
        $decisions = $form->administrativeDecisions;

        return response()->view('identity-workflow.administration-show', compact('form', 'reasons', 'decisions'))->header('Cache-Control', 'no-store, private');
    }

    public function administrationDecide(IdentityWorkflowAction $request, IdentityCardForm $form, FingerprintService $service)
    {
        $service->administer($request->user(), $form, $request->validated());

        return redirect()->route('identity-workflow.administration.show', $form)->with('status', 'تم حفظ قرار المرحلة التجريبية وإشعار المواطن دون إصدار بطاقة حكومية.');
    }

    public function requeue(IdentityWorkflowAction $request, IdentityCardForm $form, FingerprintService $service)
    {
        $service->requeue($request->user(), $form, $request->validated());
        if ($request->expectsJson()) {
            return response()->json(['message' => 'أُعيد الطلب إلى قائمة المراجعة الإدارية.']);
        }

        return redirect()->route('identity-workflow.reception', ['reference' => $form->application->reference])->with('status', 'أُعيد الطلب إلى قائمة المراجعة الإدارية.');
    }

    public function print(Request $request, IdentityCardForm $form, FingerprintService $service)
    {
        Gate::authorize('viewPrintable', $form);
        $form->load(['photo', 'witnesses', 'attestation.decider', 'application', 'receiver']);
        $latestSuccess = $service->successfulOperation($form);
        $reasons = $service->administrationReasons($form);
        $lastApproval = $form->administrativeDecisions()->where('form_revision', $form->revision)->where('action', 'approved')->with('actor')->first();
        $ready = $form->status === 'demo_completed' && $lastApproval && $latestSuccess && ! $reasons;

        return response()->view('identity-workflow.print', compact('form', 'latestSuccess', 'reasons', 'lastApproval', 'ready'))->header('Cache-Control', 'no-store, private');
    }
}
