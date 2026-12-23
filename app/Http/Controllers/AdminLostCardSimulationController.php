<?php

namespace App\Http\Controllers;

use App\Models\SimulatedDocumentBundle;
use App\Models\SimulatedPoliceReport;
use App\Models\SimulatedPublicationRequest;
use App\Services\Simulation\LostCardSimulationService;
use Illuminate\Http\Request;

class AdminLostCardSimulationController extends Controller
{
    public function __construct(
        private readonly LostCardSimulationService $service,
    ) {}

    public function index(Request $request)
    {
        abort_unless(LostCardSimulationService::enabled(), 404);
        abort_unless($request->user()?->role === 'admin', 403);

        $reportSearch = trim((string) $request->query('report_q', ''));
        $pubSearch = trim((string) $request->query('pub_q', ''));

        $reports = SimulatedPoliceReport::query()
            ->with('citizen')
            ->when($reportSearch !== '', function ($q) use ($reportSearch) {
                $q->where('report_number', 'like', '%'.$reportSearch.'%')
                    ->orWhere('citizen_name', 'like', '%'.$reportSearch.'%');
            })
            ->latest('id')
            ->paginate(10, ['*'], 'reports_page')
            ->withQueryString();

        $publications = SimulatedPublicationRequest::query()
            ->with(['citizen', 'policeReport'])
            ->when($pubSearch !== '', function ($q) use ($pubSearch) {
                $q->where('publication_register_number', 'like', '%'.$pubSearch.'%')
                    ->orWhere('request_number', 'like', '%'.$pubSearch.'%')
                    ->orWhere('citizen_name', 'like', '%'.$pubSearch.'%')
                    ->orWhere('police_report_number', 'like', '%'.$pubSearch.'%');
            })
            ->latest('id')
            ->paginate(10, ['*'], 'pubs_page')
            ->withQueryString();

        $bundles = SimulatedDocumentBundle::query()
            ->with(['citizen', 'policeReport', 'publicationRequest'])
            ->latest('id')
            ->paginate(10, ['*'], 'bundles_page')
            ->withQueryString();

        $stats = [
            'reports_total' => SimulatedPoliceReport::count(),
            'reports_registered' => SimulatedPoliceReport::where('report_status', SimulatedPoliceReport::STATUS_REGISTERED)->count(),
            'pubs_total' => SimulatedPublicationRequest::count(),
            'pubs_new' => SimulatedPublicationRequest::whereDate('submission_date', today())->count(),
            'pubs_completed' => SimulatedPublicationRequest::where('request_status', SimulatedPublicationRequest::STATUS_PUBLISHED)->count(),
            'bundles_total' => SimulatedDocumentBundle::count(),
        ];

        return response()->view('admin.simulations.lost-card', compact(
            'reports',
            'publications',
            'bundles',
            'stats',
            'reportSearch',
            'pubSearch'
        ))->header('Cache-Control', 'no-store, private');
    }

    public function regeneratePublication(Request $request, SimulatedPublicationRequest $publication)
    {
        abort_unless(LostCardSimulationService::enabled(), 404);
        abort_unless($request->user()?->role === 'admin', 403);

        $this->service->regeneratePublicationDocuments($request->user(), $publication);

        return back()->with('status', 'تمت إعادة إنشاء مستندات طلب النشر '.$publication->publication_register_number.' وتسجيل العملية في سجل التدقيق.');
    }

    public function regenerateBundle(Request $request, SimulatedDocumentBundle $bundle)
    {
        abort_unless(LostCardSimulationService::enabled(), 404);
        abort_unless($request->user()?->role === 'admin', 403);

        $this->service->regenerateBundleDocument($request->user(), $bundle);

        return back()->with('status', 'تمت إعادة إصدار حافظة المستندات '.$bundle->bundle_number.' وتسجيل العملية في سجل التدقيق.');
    }
}
