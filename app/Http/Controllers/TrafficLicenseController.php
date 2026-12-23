<?php

namespace App\Http\Controllers;

use App\Models\DrivingLicense;
use App\Models\LicenseApplication;
use App\Services\Licensing\LicenseApplicationService;
use App\Services\Licensing\CodeService;
use App\Services\Oversight\AuditTrail;
use App\Services\Pdf\DocumentVersionService;
use App\Models\CitizenDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/** Traffic department dashboards: traffic officer (review) and licence section head (final approval). */
class TrafficLicenseController extends Controller
{
    public function dashboard(Request $request)
    {
        $role = $request->user()->role;
        $statuses = $role === 'traffic_officer' ? ['submitted'] : ['referred'];
        $counts = LicenseApplication::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $filter = $request->query('status');
        $apps = LicenseApplication::with('citizen')
            ->when($filter, fn ($q) => $q->where('status', $filter), fn ($q) => $q->whereIn('status', $statuses))
            ->orderBy('submitted_at')->paginate(15)->withQueryString();

        return view('traffic.dashboard', ['apps' => $apps, 'counts' => $counts, 'role' => $role, 'filter' => $filter]);
    }

    public function show(Request $request, LicenseApplication $application)
    {
        Gate::authorize('view', $application);
        abort_if($application->status === 'draft', 404);
        $states = app(LicenseApplicationService::class)->examStates($application);
        app(AuditTrail::class)->record('license_application.viewed', 'license_application', $application->id, $request->user(), 'success', ['action' => 'viewed']);

        return view('traffic.show', ['app' => $application, 'states' => $states, 'license' => $application->license, 'person' => $application->personal_data ?? []]);
    }

    public function officer(Request $request, LicenseApplication $application, LicenseApplicationService $svc)
    {
        Gate::authorize('review', $application);
        $data = $request->validate(['action' => ['required', 'in:return,reject,refer'], 'reason' => ['nullable', 'string', 'max:1000']]);
        $svc->officerDecision($request->user(), $application, $data['action'], $data['reason'] ?? null);

        return redirect()->route('traffic.applications.show', $application)->with('status', 'سُجّل قرارك.');
    }

    public function head(Request $request, LicenseApplication $application, LicenseApplicationService $svc)
    {
        Gate::authorize('decide', $application);
        $data = $request->validate(['action' => ['required', 'in:approve,return,reject'], 'reason' => ['nullable', 'string', 'max:1000']]);
        $svc->headDecision($request->user(), $application, $data['action'], $data['reason'] ?? null);

        return redirect()->route('traffic.applications.show', $application)->with('status', $data['action'] === 'approve' ? 'اعتُمد الطلب وصدرت الرخصة.' : 'سُجّل قرارك.');
    }

    /** Application form print — rendered with the existing DomPDF stack used by the other driving-licence forms. */
    public function form(Request $request, LicenseApplication $application)
    {
        Gate::authorize('print', $application);
        $states = app(LicenseApplicationService::class)->examStates($application);
        $pdf = app('dompdf.wrapper')->loadView('traffic.form-pdf', ['app' => $application, 'states' => $states, 'person' => $application->personal_data ?? [], 'license' => $application->license])
            ->setPaper('a4', 'portrait')->setOptions(['isRemoteEnabled' => false]);

        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="license-form-'.$application->reference.'.pdf"', 'Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff']);
    }

    /** Licence card print — latest PDF produced by the unified PDF mechanism. */
    public function card(Request $request, DrivingLicense $license)
    {
        Gate::authorize('print', $license->application);
        $document = CitizenDocument::findOrFail($license->citizen_document_id);
        $copy = app(DocumentVersionService::class)->latestPdf($document);
        abort_unless($copy, 404);
        $bytes = Storage::disk('documents')->get($copy->storage_path);

        return response($bytes, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="driving-license-'.$license->license_number.'.pdf"', 'Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff']);
    }
}
