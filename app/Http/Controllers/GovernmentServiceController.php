<?php

namespace App\Http\Controllers;

use App\Models\BirthCertificateDraft;
use App\Models\DrivingLicenseDraft;
use App\Models\GovernmentService;
use App\Services\LostCardWorkflow;
use App\Services\Registration\MockCivilSystems;
use App\Services\ServiceEligibility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class GovernmentServiceController extends Controller
{
    public function index(Request $request): Response
    {
        $type = $request->route('documentType');
        $services = GovernmentService::where('is_active', true)
            ->whereNotIn('document_type', GovernmentService::RETIRED_PUBLIC_DOCUMENT_TYPES)
            ->whereNotIn('code', GovernmentService::RETIRED_PUBLIC_CODES)
            ->whereIn('document_type', match ($type) {
                'identity' => ['identity', 'birth_certificate'],
                'driving_license' => ['driving_license'],
                default => [$type],
            })
            ->orderBy('id')->paginate(12);
        $title = match ($type) {
            'identity' => 'خدمات الأحوال المدنية',
            default => 'خدمات '.GovernmentService::DOCUMENT_TYPES[$type],
        };

        return response()->view('public.services.index', compact('services', 'title'));
    }

    public function legacyDetail(Request $request, ServiceEligibility $eligibility): Response
    {
        $prefix = ['identity' => 'identity', 'passport' => 'passport', 'driving_license' => 'license'][$request->route('documentType')];
        $suffix = ['first-issue' => 'first-issue', 'renewal' => 'renewal', 'lost-replacement' => 'lost'][$request->route('type')] ?? null;
        abort_unless($suffix, 404);

        return $this->show($request, GovernmentService::resolveCode($prefix.'-'.$suffix), $eligibility);
    }

    public function show(Request $request, GovernmentService $service, ServiceEligibility $eligibility): Response
    {
        abort_unless($service->isPubliclyOffered(), 404);

        $report = $request->user()?->role === 'citizen' ? $eligibility->evaluate($request->user(), $service) : null;
        $reasons = $report?->reasons();

        return response()->view('public.services.show', compact('service', 'reasons', 'report'))->header('Cache-Control', 'no-store, private');
    }

    public function entry(Request $request, ServiceEligibility $eligibility): Response|RedirectResponse
    {
        $data = Validator::make($request->query(), ['service' => ['nullable', 'string', 'max:100']])->validate();
        if (empty($data['service'])) {
            $services = GovernmentService::where('is_active', true)->whereNotIn('document_type', GovernmentService::RETIRED_PUBLIC_DOCUMENT_TYPES)->orderBy('id')->paginate(12);

            return response()->view('public.services.index', ['services' => $services, 'title' => 'اختر الخدمة الحكومية'])->header('Cache-Control', 'no-store, private');
        }

        return $this->start($request, GovernmentService::resolveCode($data['service']), $eligibility);
    }

    public function start(Request $request, GovernmentService $service, ServiceEligibility $eligibility): Response|RedirectResponse
    {
        abort_unless($service->isPubliclyOffered(), 404);

        if ($service->code === 'identity-first-issue' && $service->is_active && $service->rules_approved) {
            return redirect()->route('citizen.identity-card.index');
        }

        if ($service->code === 'passport-first-issue' && MockCivilSystems::enabled()) {
            abort_unless($service->is_active, 404);

            return redirect()->route('citizen.passport.create');
        }
        if ($service->code === 'identity-lost' && LostCardWorkflow::enabled()) {
            return redirect()->route('citizen.lost-cards.index');
        }
        if ($service->code === 'license-renewal' && $service->is_active && $service->rules_approved) {
            return redirect()->route('citizen.license-renewal.index');
        }
        $report = $eligibility->evaluate($request->user(), $service);
        $reasons = $report->reasons();
        if ($service->code === 'identity-renewal' && ! $reasons) {
            return redirect()->route('citizen.identity-renewal.start');
        }
        $draft = $service->code === 'birth-certificate-first-issue'
            ? BirthCertificateDraft::where('user_id', $request->user()->id)->where('government_service_id', $service->id)->first()
            : null;
        $draftData = [];
        if ($service->code === 'license-first-issue') {
            $draft = DrivingLicenseDraft::where('user_id', $request->user()->id)->where('government_service_id', $service->id)->first();
            $draftData = $draft?->payload['data'] ?? [];
        }
        $civilIdentity = $service->code === 'license-first-issue' && MockCivilSystems::enabled() && $request->user()->mock_person_id
            ? DB::table('mock_civil_persons')->where('id', $request->user()->mock_person_id)->first(['name', 'national_id', 'birth_date', 'birth_place'])
            : null;

        $editPayload = null;
        $editToken = $request->query('edit');
        if (is_string($editToken) && Str::isUuid($editToken)) {
            $preview = $request->session()->get('request_previews.'.$editToken);
            if ($preview && $preview['user_id'] === $request->user()->id
                && $preview['service_id'] === $service->id && $preview['expires_at'] >= now()->timestamp) {
                $editPayload = $preview['payload'];
                $draftData = $editPayload['data'] ?? [];
            }
        }

        return response()->view('citizen.applications.create', compact('service', 'reasons', 'report', 'draft', 'draftData', 'civilIdentity', 'editPayload'), $reasons ? 422 : 200)->header('Cache-Control', 'no-store, private');
    }
}
