<?php

namespace App\Http\Controllers;

use App\Enums\ServiceRequestStatus;
use App\Http\Requests\AssignReviewRequest;
use App\Http\Requests\ResolveReviewDeficiencyRequest;
use App\Http\Requests\ResubmitReviewedRequest;
use App\Http\Requests\ReviewDecisionRequest;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\User;
use App\Services\Identity\IdentityJourney;
use App\Services\Identity\InitialIdentityReview;
use App\Services\Operations\AppointmentBookings;
use App\Services\Operations\LockedRequest;
use App\Services\Registration\MockCivilSystems;
use App\Services\Review\ReviewAdministration;
use App\Services\Review\ReviewSnapshot;
use App\Services\ServiceEligibility;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ApplicationReviewController extends Controller
{
    public function identityStep(Request $request, string $id)
    {
        $input = $request->validate([
            'task' => ['required', 'in:photo,witness_1,witness_2,previous_card'],
            'outcome' => ['required', 'in:approved,correction_required'],
            'decision_token' => ['required', 'uuid'], 'fingerprint' => ['required', 'string', 'size:64'],
            'note' => ['nullable', 'string', 'max:1000'], 'confirmed' => ['sometimes', 'accepted'],
            'consent_method' => ['nullable', 'in:signed_statement,independent_confirmation'],
            'consent_reference' => ['nullable', 'string', 'min:3', 'max:200'],
        ]);
        $application = CitizenServiceRequest::findOrFail($id);
        $review = app(InitialIdentityReview::class);
        $review->record($request->user(), $application, $input);
        $response = redirect()->route('employee.applications.review', $id)
            ->with('status', 'حُفظت نتيجة مراجعة العنصر وأدلتها.');
        if (($application->identityCardForm?->isRenewal() || $application->identityCardForm?->isLostReplacement()) && $input['outcome'] === 'approved') {
            $remaining = collect($review->tasks($application->identityCardForm))->reject(fn ($task) => $task['approved']);
            if ($remaining->isNotEmpty()) {
                return $response->withFragment('identity-task-'.$remaining->keys()->first());
            }
            if ($request->user()->can('transition', [$application->fresh(), ServiceRequestStatus::Accepted])) {
                return $response->withFragment('renewal-pickup-booking')
                    ->with('status', 'اكتملت مراجعة الصورة. اختر الآن موعد استلام البطاقة.');
            }
        }

        return $response;
    }

    public function index(Request $request)
    {
        Gate::authorize('searchCitizens', User::class);
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'service' => ['nullable', 'integer', 'min:1'], 'status' => ['nullable', 'in:submitted,under_review,requires_correction,accepted,approved,rejected,processing,completed,cancelled'], 'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'], 'assigned_to' => ['nullable', 'integer', 'min:1'], 'mine' => ['sometimes', 'boolean'], 'requirements' => ['nullable', 'in:ready,missing,unknown'], 'page' => ['sometimes', 'integer', 'min:1']]);
        $serviceIds = $request->user()->reviewPermissions()->where(fn ($q) => $q->where('can_review', true)->orWhere('can_approve', true)->orWhere('can_assign', true))->pluck('government_service_id');
        $services = GovernmentService::whereIn('id', $serviceIds)->get(['id', 'name']);
        $applications = CitizenServiceRequest::with(['citizen', 'assignee', 'charge'])->whereIn('government_service_id', $serviceIds)->whereHas('citizen', fn ($q) => $q->where('role', 'citizen'))
            ->whereDoesntHave('passportApplication')
            ->when(filled($filters['search'] ?? null), fn ($q) => $q->where('reference', $filters['search']))
            ->when($filters['service'] ?? null, fn ($q, $id) => $q->where('government_service_id', $id))
            ->when($filters['status'] ?? null, fn ($q, $state) => $q->where('status', $state))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('submitted_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('submitted_at', '<=', $date))
            ->when($filters['assigned_to'] ?? null, fn ($q, $id) => $q->where('assigned_to', $id))
            ->when($request->boolean('mine'), fn ($q) => $q->where('assigned_to', $request->user()->id))
            ->when(($filters['requirements'] ?? null) === 'unknown', fn ($q) => $q->whereNull('requirements_result'))
            ->when(in_array($filters['requirements'] ?? null, ['ready', 'missing'], true), fn ($q) => $q->where('requirements_result->eligible', $filters['requirements'] === 'ready'))
            ->latest('id')->paginate(15)->withQueryString();

        return response()->view('employee.applications.index', compact('applications', 'services'))->header('Cache-Control', 'no-store, private');
    }

    public function show(Request $request, string $id, ServiceEligibility $eligibility)
    {
        $initial = CitizenServiceRequest::findOrFail($id);

        return app(LockedRequest::class)->run(auth()->user(), $initial, 'viewReview', function ($actor, $owner, $service, $application) use ($eligibility, $request) {
            auth()->setUser($actor);
            $application->load(['citizen', 'assignee', 'deficiencies', 'reviewDecisions.actor']);
            abort_unless($application->service, 422);
            $report = $eligibility->evaluate($application->citizen, $application->service, $application, ServiceRequestStatus::Accepted);
            $approvalReport = $eligibility->evaluate($application->citizen, $application->service, $application, ServiceRequestStatus::Processing);
            $fingerprint = app(ReviewSnapshot::class)->fingerprint($application);
            $reviewers = User::where('role', 'employee')->where('is_active', true)->whereHas('reviewPermissions', fn ($q) => $q->where('government_service_id', $application->government_service_id)->where('can_review', true))->get(['id', 'name']);
            $registrySuggestedSection = $this->suggestedRegistrySection($application);
            $registryIdentity = $owner->mock_person_id && MockCivilSystems::enabled() && Gate::allows('viewAnyDemoCivilRegistry', User::class)
                ? DB::table('mock_civil_persons')->where('id', $owner->mock_person_id)->first(['name', 'national_id', 'birth_date', 'birth_place', 'gender', 'nationality', 'father_name', 'mother_name'])
                : null;

            return response(view('employee.reviews.show', compact('application', 'report', 'approvalReport', 'fingerprint', 'reviewers', 'registrySuggestedSection', 'registryIdentity') + ['returnContext' => $this->reviewReturnContext($request)])->render())->header('Cache-Control', 'no-store, private');
        });
    }

    private function reviewReturnContext(Request $request): array
    {
        $source = $request->query('return_to');
        if ($source === 'dashboard') {
            return ['return_to' => 'dashboard'];
        }
        if ($source !== 'review_list') {
            return [];
        }

        $rules = [
            'search' => ['nullable', 'string', 'max:100'],
            'service' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', Rule::in(array_column(ServiceRequestStatus::cases(), 'value'))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'assigned_to' => ['nullable', 'integer', 'min:1'],
            'mine' => ['sometimes', 'boolean'],
            'requirements' => ['nullable', 'in:ready,missing,unknown'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
        $filters = Arr::only($request->query(), array_keys($rules));
        if (array_filter($filters, 'is_array')) {
            return [];
        }

        $validation = validator($filters, $rules);
        if ($validation->fails()) {
            return [];
        }

        $filters = array_filter($validation->validated(), fn ($value) => $value !== null);
        if (isset($filters['from'], $filters['to']) && strcmp($filters['to'], $filters['from']) < 0) {
            return [];
        }

        return ['return_to' => 'review_list'] + $filters;
    }

    private function suggestedRegistrySection(CitizenServiceRequest $application): ?string
    {
        $snapshot = $application->service_snapshot ?? [];
        $code = $snapshot['code'] ?? $application->service_code;
        $documentType = $snapshot['document_type'] ?? $application->service?->document_type;
        $operation = $snapshot['operation'] ?? $application->request_type;
        $documentTypes = [
            'birth_certificate' => 'birth',
            'identity' => 'identity_card',
            'marriage' => 'marriage',
            'divorce' => 'divorce',
            'death' => 'death',
            'family' => 'family',
            'correction' => 'correction',
            'civil_restriction' => 'restriction',
        ];
        $serviceCodes = [
            'birth-certificate-first-issue' => 'birth',
            'identity-first-issue' => 'identity_card',
            'identity-renewal' => 'identity_card',
            'identity-replacement' => 'identity_card',
            'marriage-registration' => 'marriage',
            'marriage-certificate' => 'marriage',
            'divorce-registration' => 'divorce',
            'divorce-certificate' => 'divorce',
            'death-registration' => 'death',
            'death-certificate' => 'death',
            'family-registration' => 'family',
            'family-card' => 'family',
            'civil-data-correction' => 'correction',
            'civil-restriction' => 'restriction',
        ];
        $byType = $documentTypes[$documentType] ?? $documentTypes[$application->request_type] ?? null;
        if ($byType) {
            return $byType;
        }
        $byCode = $serviceCodes[$code] ?? $serviceCodes[$application->service_code] ?? null;
        if ($byCode) {
            return $byCode;
        }

        return [
            'birth-certificate-first-issue:issue' => 'birth',
            'identity-first-issue:issue' => 'identity_card',
        ][$code.':'.$operation] ?? null;
    }

    public function decide(ReviewDecisionRequest $request, string $id)
    {
        $application = CitizenServiceRequest::findOrFail($id);
        $next = match ($request->validated('action')) {
            'start' => ServiceRequestStatus::UnderReview,'accept' => ServiceRequestStatus::Accepted,'return' => ServiceRequestStatus::RequiresCorrection,'reject' => ServiceRequestStatus::Rejected,'approve' => ServiceRequestStatus::Approved
        };
        if ($next === ServiceRequestStatus::Accepted && $application->service_code === 'identity-first-issue'
            && IdentityJourney::applies($application) && ! $request->validated('appointment_slot_id')
            && (! $request->validated('visit_starts_at') || ! $request->validated('visit_center'))
            && ! app(AppointmentBookings::class)->existingForAcceptance($application)) {
            throw ValidationException::withMessages(['appointment_slot_id' => 'اختر موعد الحضور قبل القبول المبدئي.']);
        }
        $application->transitionTo($next, $request->user(), $request->validated('public_reason'), $request->validated());

        return redirect()->route('employee.applications.review', ['id' => $id] + $this->reviewReturnContext($request))->with('status', 'تم تسجيل القرار وتحديث الطلب دون إصدار وثيقة.');
    }

    public function assign(AssignReviewRequest $request, string $id, ReviewAdministration $reviews)
    {
        $reviews->assign($request->user(), CitizenServiceRequest::findOrFail($id), $request->validated());

        return redirect()->route('employee.applications.review', ['id' => $id] + $this->reviewReturnContext($request))->with('status', 'تم تسجيل إسناد الطلب.');
    }

    public function resolve(ResolveReviewDeficiencyRequest $request, string $id, string $deficiency, ReviewAdministration $reviews)
    {
        $application = CitizenServiceRequest::findOrFail($id);
        $row = $application->deficiencies()->findOrFail($deficiency);
        $reviews->resolve($request->user(), $application, $row, $request->validated());

        return redirect()->route('employee.applications.review', $id)->with('status', 'تم توثيق التحقق من استكمال النقص.');
    }

    public function correction(Request $request, string $id)
    {
        $initial = $request->user()->serviceRequests()->findOrFail($id);
        if ($initial->service_code === 'passport-first-issue' && $initial->passportApplication) {
            return redirect()->route('citizen.passport.show', $initial->passportApplication);
        }
        if (IdentityJourney::applies($initial) && $initial->status === 'requires_correction') {
            return redirect()->route('citizen.identity-card.show', $initial->identityCardForm);
        }

        return app(LockedRequest::class)->run($request->user(), $initial, 'view', function ($actor, $owner, $service, $application) {
            abort_unless($actor->role === 'citizen' && $actor->id === $owner->id, 403);
            auth()->setUser($actor);
            abort_unless($application->status === 'requires_correction', 403);
            $deficiencies = $application->deficiencies()->where('status', '!=', 'resolved')->get();
            $fingerprint = app(ReviewSnapshot::class)->fingerprint($application);

            return response(view('citizen.applications.correction', compact('application', 'deficiencies', 'fingerprint'))->render())->header('Cache-Control', 'no-store, private');
        });
    }

    public function resubmit(ResubmitReviewedRequest $request, string $id)
    {
        $application = $request->user()->serviceRequests()->findOrFail($id);
        $application->transitionTo(ServiceRequestStatus::Submitted, $request->user(), null, $request->validated());

        return redirect()->route('citizen.applications.show', $id)->with('status', 'أعيد تقديم الطلب. تبقى النواقص بانتظار تحقق الموظف مع حفظ سجل الإرجاع السابق.');
    }
}
