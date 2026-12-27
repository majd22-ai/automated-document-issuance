<?php

namespace App\Http\Controllers;

use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Services\Identity\IdentityJourney;
use App\Services\Tracking\ApplicationTimeline;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class ApplicationTrackingController extends Controller
{
    private const FILTER_RULES = [
        'search' => ['nullable', 'string', 'max:100'],
        'status' => ['nullable', 'in:submitted,under_review,requires_correction,accepted,approved,processing,completed,rejected,cancelled'],
        'service' => ['nullable', 'integer', 'min:1'],
        'submitted_from' => ['nullable', 'date_format:Y-m-d'],
        'submitted_to' => ['nullable', 'date_format:Y-m-d'],
        'updated_from' => ['nullable', 'date_format:Y-m-d'],
        'updated_to' => ['nullable', 'date_format:Y-m-d'],
        'page' => ['sometimes', 'integer', 'min:1'],
    ];

    public function inquiry(Request $request)
    {
        $user = $request->user();
        if ($user->role !== 'citizen') {
            return redirect()->route($user->role === 'employee' ? 'employee.tracking.index'
                : ($user->role === 'admin' ? 'admin.dashboard' : 'citizen.applications.index'));
        }

        $searching = $request->hasAny(['service', 'reference']);
        $filters = $searching ? $request->validate([
            'service' => ['nullable', 'integer', 'min:1'],
            'reference' => ['required', 'string', 'max:100'],
        ], ['reference.required' => 'أدخل الرقم المرجعي للطلب.']) : [];
        if ($searching) {
            $reference = strtoupper(trim($filters['reference']));
            $application = $user->serviceRequests()
                ->when(filled($filters['service'] ?? null), fn ($q) => $q->where('government_service_id', $filters['service']))
                ->where('reference', $reference)
                ->first();
            if ($application) {
                return redirect()->route('citizen.applications.show', $application->id);
            }
        }

        $previousServices = $user->serviceRequests()->select('government_service_id');
        $services = GovernmentService::where(fn ($query) => $query->where('is_active', true)
            ->orWhereIn('id', $previousServices))->orderBy('name')->get(['id', 'name']);
        $recentRequests = $user->serviceRequests()
            ->with(['service', 'charge', 'attachments', 'issuedDocument.delivery'])
            ->latest('id')
            ->take(10)
            ->get();

        return response()->view('tracking.inquiry', compact('services', 'filters', 'searching', 'recentRequests'))->header('Cache-Control', 'no-store, private');
    }

    public function index(Request $request)
    {
        $rules = self::FILTER_RULES;
        $rules['submitted_to'][] = 'after_or_equal:submitted_from';
        $rules['updated_to'][] = 'after_or_equal:updated_from';
        $filters = $request->validate($rules);
        $employee = $request->user()->role === 'employee';
        $ids = $employee ? $request->user()->reviewPermissions()->where(fn ($q) => $q->where('can_review', true)->orWhere('can_approve', true)->orWhere('can_assign', true)->orWhere('can_issue', true)->orWhere('can_deliver', true))->pluck('government_service_id') : null;
        $services = GovernmentService::when($employee, fn ($q) => $q->whereIn('id', $ids))->get(['id', 'name']);
        $query = $employee ? CitizenServiceRequest::whereIn('government_service_id', $ids) : $request->user()->serviceRequests()->getQuery();
        if ($employee) {
            $query->whereDoesntHave('passportApplication');
        }
        $query->with(['issuedDocument.delivery', 'service', 'charge', 'attachments']);
        foreach (['search' => 'reference', 'status' => 'status', 'service' => 'government_service_id'] as $key => $column) {
            if (filled($filters[$key] ?? null)) {
                $query->where($column, $filters[$key]);
            }
        }
        foreach (['submitted' => 'submitted_at', 'updated' => 'updated_at'] as $key => $column) {
            if ($filters[$key.'_from'] ?? null) {
                $query->whereDate($column, '>=', $filters[$key.'_from']);
            }
            if ($filters[$key.'_to'] ?? null) {
                $query->whereDate($column, '<=', $filters[$key.'_to']);
            }
        }
        $applications = $query->latest('id')->paginate(15)->withQueryString();

        $trackingContext = ['return_to' => 'tracking_list'] + Arr::whereNotNull($filters);

        return response()->view('tracking.index', compact('applications', 'services', 'employee', 'trackingContext'))->header('Cache-Control', 'no-store, private');
    }

    public function show(Request $request, string $id)
    {
        $application = $request->user()->role === 'citizen' ? $request->user()->serviceRequests()->findOrFail($id) : CitizenServiceRequest::findOrFail($id);
        if ($application->service_code === 'passport-first-issue' && $passport = $application->passportApplication) {
            Gate::authorize('view', $passport);

            return redirect()->route($request->user()->role.'.passport.show', $passport);
        }
        Gate::authorize('track', $application);
        if ($request->user()->role === 'citizen' && $application->service_code === 'identity-first-issue'
            && IdentityJourney::applies($application)) {
            return ($application->status === 'requires_correction'
                ? redirect()->route('citizen.identity-card.show', $application->identityCardForm)
                : redirect()->route('citizen.notifications.index'))->header('Cache-Control', 'no-store, private');
        }
        $application->loadMissing(['charge', 'attachments', 'issuedDocument.delivery', 'service']);
        $request->validate(['timeline_page' => ['sometimes', 'integer', 'min:1']]);
        $timeline = app(ApplicationTimeline::class)->rows($application, staffView: $request->user()->role !== 'citizen');
        $nextAction = app(ApplicationTimeline::class)->nextAction($application);
        $lastDecision = $application->reviewDecisions()->whereIn('action', ['start', 'return', 'resubmit', 'accept', 'reject', 'approve', 'completed'])->latest('id')->first(['action', 'public_reason', 'decided_at']);

        [$returnRoute, $returnFilters] = $this->trackingReturnContext($request);
        if ($request->user()->role === 'citizen'
            && $application->service_code === 'identity-lost'
            && ! IdentityJourney::applies($application)) {
            $application->loadMissing(['charge', 'issuedDocument', 'service', 'appointments.slot']);
            $appointment = $application->appointments
                ->whereIn('status', ['booked', 'confirmed', 'completed'])
                ->sortByDesc('id')
                ->first();

            return response()
                ->view('citizen.lost-cards.confirmation', compact('application', 'appointment', 'returnRoute', 'returnFilters'))
                ->header('Cache-Control', 'no-store, private');
        }

        return response()->view('tracking.show', compact('application', 'timeline', 'nextAction', 'lastDecision', 'returnRoute', 'returnFilters'))->header('Cache-Control', 'no-store, private');
    }

    private function trackingReturnContext(Request $request): array
    {
        $employee = $request->user()->role === 'employee';
        $listRoute = $employee ? 'employee.tracking.index' : 'citizen.applications.index';
        $source = $request->query('return_to');
        if ($employee && $source === 'dashboard') {
            return ['employee.dashboard', []];
        }
        if ($source !== 'tracking_list') {
            return [$listRoute, []];
        }

        $filters = Arr::only($request->query(), array_keys(self::FILTER_RULES));
        if (array_filter($filters, 'is_array')) {
            return [$listRoute, []];
        }

        $validation = validator($filters, self::FILTER_RULES);
        if ($validation->fails()) {
            return [$listRoute, []];
        }

        $filters = Arr::whereNotNull($validation->validated());
        foreach (['submitted', 'updated'] as $range) {
            $from = $filters[$range.'_from'] ?? null;
            $to = $filters[$range.'_to'] ?? null;
            if ($from !== null && $to !== null && strcmp($to, $from) < 0) {
                return [$listRoute, []];
            }
        }

        return [$listRoute, $filters];
    }
}
