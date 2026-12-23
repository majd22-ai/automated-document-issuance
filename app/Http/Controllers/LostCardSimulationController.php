<?php

namespace App\Http\Controllers;

use App\Models\SimulatedDocumentBundle;
use App\Models\SimulatedPoliceReport;
use App\Models\SimulatedPublicationRequest;
use App\Services\LostCardWorkflow;
use App\Services\Simulation\LostCardSimulationPdfService;
use App\Services\Simulation\LostCardSimulationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LostCardSimulationController extends Controller
{
    public function __construct(
        private readonly LostCardSimulationService $service,
        private readonly LostCardSimulationPdfService $pdfService,
    ) {}

    public function index(Request $request)
    {
        $this->ensureEnabled();
        $user = $request->user();

        $reports = SimulatedPoliceReport::where('citizen_id', $user->id)
            ->with(['latestPublication.bundle'])
            ->latest('id')
            ->get();

        $publications = SimulatedPublicationRequest::where('citizen_id', $user->id)
            ->with(['policeReport', 'bundle'])
            ->latest('id')
            ->get();

        $bundles = SimulatedDocumentBundle::where('citizen_id', $user->id)
            ->with(['policeReport', 'publicationRequest'])
            ->latest('id')
            ->get();

        $currentStep = 1;
        if ($bundles->isNotEmpty()) {
            $currentStep = 6;
        } elseif ($publications->isNotEmpty()) {
            $currentStep = 5;
        } elseif ($reports->isNotEmpty()) {
            $currentStep = 3;
        }

        return $this->privateView('simulations.lost-card.index', [
            'reports' => $reports,
            'publications' => $publications,
            'bundles' => $bundles,
            'currentStep' => $currentStep,
        ]);
    }

    public function policeForm(Request $request)
    {
        $this->ensureEnabled();
        $user = $request->user();

        return $this->privateView('simulations.lost-card.police-create', [
            'user' => $user,
            'circumstances' => SimulatedPoliceReport::CIRCUMSTANCES,
            'governorates' => SimulatedPublicationRequest::GOVERNORATES,
            'idempotencyKey' => (string) Str::uuid(),
            'currentStep' => 1,
        ]);
    }

    public function storePoliceReport(Request $request)
    {
        $this->ensureEnabled();
        $validated = $request->validate([
            'citizen_name' => ['required', 'string', 'max:150', function ($attribute, $value, $fail) {
                if (! LostCardWorkflow::isQuadrupleName($value)) {
                    $fail('أدخل الاسم الرباعي كما هو في البطاقة (أربعة مقاطع على الأقل).');
                }
            }],
            'national_number' => ['nullable', 'string', 'max:30'],
            'residence' => ['required', 'string', 'max:200'],
            'loss_date' => ['required', 'date', 'before_or_equal:today'],
            'loss_location' => ['required', 'string', 'max:200'],
            'loss_circumstances' => ['nullable', 'string', 'in:'.implode(',', array_keys(SimulatedPoliceReport::CIRCUMSTANCES))],
            'additional_details' => ['nullable', 'string', 'max:1000'],
            'idempotency_key' => ['nullable', 'string', 'max:80'],
        ], [
            'citizen_name.required' => 'الاسم الرباعي كما هو في البطاقة مطلوب.',
            'residence.required' => 'مكان السكن مطلوب.',
            'loss_date.required' => 'تاريخ فقدان البطاقة مطلوب.',
            'loss_date.before_or_equal' => 'لا يمكن أن يكون تاريخ الفقدان في المستقبل.',
            'loss_location.required' => 'مكان فقدان البطاقة مطلوب.',
        ]);

        $report = $this->service->createPoliceReport($request->user(), $validated);

        return redirect()
            ->route('simulation.lost-card.police.show', $report)
            ->with('status', 'تم تسجيل بلاغ فقدان البطاقة بنجاح في نظام المحاكاة.');
    }

    public function showPoliceReport(Request $request, SimulatedPoliceReport $report)
    {
        $this->ensureEnabled();
        $this->authorizeOwnerOrStaff($request, $report->citizen_id);
        $report->load('latestPublication.bundle');

        return $this->privateView('simulations.lost-card.police-show', [
            'report' => $report,
            'currentStep' => 2,
        ]);
    }

    public function downloadPoliceReportPdf(Request $request, SimulatedPoliceReport $report)
    {
        $this->ensureEnabled();
        $this->authorizeOwnerOrStaff($request, $report->citizen_id);

        if (! $report->report_pdf_path || ! Storage::disk('local')->exists($report->report_pdf_path)) {
            $path = $this->pdfService->generatePoliceReportPdf($report);
            $report->forceFill(['report_pdf_path' => $path])->save();
        }

        $inline = $request->boolean('preview');
        $bytes = Storage::disk('local')->get($report->report_pdf_path);
        $filename = 'سند_بلاغ_فقدان_'.$report->report_number.'.pdf';

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="'.rawurlencode($filename).'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function publicationStart(Request $request)
    {
        $this->ensureEnabled();
        $user = $request->user();
        $verifiedReport = null;

        if ($request->filled('report')) {
            try {
                $verifiedReport = $this->service->verifyPoliceReportForPublication($user, (string) $request->query('report'));
            } catch (ValidationException $e) {
                return redirect()->route('simulation.lost-card.publication.start')
                    ->withErrors($e->errors())
                    ->withInput(['police_report_number' => $request->query('report')]);
            }
        }

        $latestReport = $verifiedReport ?? SimulatedPoliceReport::where('citizen_id', $user->id)->latest('id')->first();

        return $this->privateView('simulations.lost-card.publication-create', [
            'verifiedReport' => $verifiedReport,
            'latestReport' => $latestReport,
            'governorates' => SimulatedPublicationRequest::GOVERNORATES,
            'user' => $user,
            'idempotencyKey' => (string) Str::uuid(),
            'currentStep' => 3,
        ]);
    }

    public function verifyReportForPublication(Request $request)
    {
        $this->ensureEnabled();
        $validated = $request->validate([
            'police_report_number' => ['required', 'string', 'max:40'],
        ], [
            'police_report_number.required' => 'يرجى إدخال رقم بلاغ فقدان البطاقة للتحقق.',
        ]);

        $report = $this->service->verifyPoliceReportForPublication($request->user(), $validated['police_report_number']);

        return redirect()
            ->route('simulation.lost-card.publication.start', ['report' => $report->report_number])
            ->with('status', 'تم التحقق من بلاغ الفقدان بنجاح. يمكنك الآن استكمال طلب محاكاة النشر.');
    }

    public function reviewPublication(Request $request)
    {
        $this->ensureEnabled();
        $validated = $request->validate([
            'police_report_number' => ['required', 'string', 'max:40'],
            'card_number' => ['nullable', 'string', 'max:40'],
            'card_issue_date' => ['nullable', 'date', 'before_or_equal:today'],
            'card_issue_governorate' => ['required', 'string', 'in:'.implode(',', SimulatedPublicationRequest::GOVERNORATES)],
            'phone_number' => ['required', 'string', 'max:30'],
            'idempotency_key' => ['nullable', 'string', 'max:80'],
        ], [
            'card_issue_governorate.required' => 'يرجى اختيار محافظة إصدار البطاقة.',
            'phone_number.required' => 'رقم الهاتف مطلوب.',
        ]);

        $report = $this->service->verifyPoliceReportForPublication($request->user(), $validated['police_report_number']);

        return $this->privateView('simulations.lost-card.publication-review', [
            'report' => $report,
            'draft' => $validated,
            'currentStep' => 3,
        ]);
    }

    public function storePublication(Request $request)
    {
        $this->ensureEnabled();
        $validated = $request->validate([
            'police_report_number' => ['required', 'string', 'max:40'],
            'card_number' => ['nullable', 'string', 'max:40'],
            'card_issue_date' => ['nullable', 'date', 'before_or_equal:today'],
            'card_issue_governorate' => ['required', 'string', 'in:'.implode(',', SimulatedPublicationRequest::GOVERNORATES)],
            'phone_number' => ['required', 'string', 'max:30'],
            'declaration' => ['accepted'],
            'idempotency_key' => ['nullable', 'string', 'max:80'],
        ], [
            'declaration.accepted' => 'يجب الموافقة على الإقرار قبل تأكيد طلب النشر التجريبي.',
            'card_issue_governorate.required' => 'يرجى اختيار محافظة إصدار البطاقة.',
            'phone_number.required' => 'رقم الهاتف مطلوب.',
        ]);

        $report = $this->service->verifyPoliceReportForPublication($request->user(), $validated['police_report_number']);
        $publication = $this->service->createPublicationRequest($request->user(), $report, $validated);

        return redirect()
            ->route('simulation.lost-card.publication.show', $publication)
            ->with('status', 'تمت محاكاة نشر إعلان فقدان البطاقة وإصدار رقم قيد النشر والإفادة بنجاح.');
    }

    public function showPublication(Request $request, SimulatedPublicationRequest $publication)
    {
        $this->ensureEnabled();
        $this->authorizeOwnerOrStaff($request, $publication->citizen_id);
        $publication->load(['policeReport', 'bundle']);

        return $this->privateView('simulations.lost-card.publication-show', [
            'publication' => $publication,
            'currentStep' => 4,
        ]);
    }

    public function downloadNewspaperPdf(Request $request, SimulatedPublicationRequest $publication)
    {
        $this->ensureEnabled();
        $this->authorizeOwnerOrStaff($request, $publication->citizen_id);

        if (! $publication->newspaper_pdf_path || ! Storage::disk('local')->exists($publication->newspaper_pdf_path)) {
            $path = $this->pdfService->generateNewspaperPdf($publication);
            $publication->forceFill(['newspaper_pdf_path' => $path])->save();
        }

        $inline = $request->boolean('preview');
        $bytes = Storage::disk('local')->get($publication->newspaper_pdf_path);
        $filename = 'صفحة_صحيفة_الثورة_محاكاة_'.$publication->publication_register_number.'.pdf';

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="'.rawurlencode($filename).'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function downloadCertificatePdf(Request $request, SimulatedPublicationRequest $publication)
    {
        $this->ensureEnabled();
        $this->authorizeOwnerOrStaff($request, $publication->citizen_id);

        if (! $publication->publication_certificate_pdf_path || ! Storage::disk('local')->exists($publication->publication_certificate_pdf_path)) {
            $path = $this->pdfService->generatePublicationCertificatePdf($publication);
            $publication->forceFill(['publication_certificate_pdf_path' => $path])->save();
        }

        $inline = $request->boolean('preview');
        $bytes = Storage::disk('local')->get($publication->publication_certificate_pdf_path);
        $filename = 'إفادة_محاكاة_نشر_'.$publication->publication_register_number.'.pdf';

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="'.rawurlencode($filename).'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function issueBundle(Request $request, SimulatedPublicationRequest $publication)
    {
        $this->ensureEnabled();
        $this->authorizeOwnerOrStaff($request, $publication->citizen_id);
        $publication->load('policeReport');
        abort_unless($publication->policeReport, 422, 'بلاغ الشرطة المرتبط غير موجود.');

        $bundle = $this->service->issueOrGetBundle($request->user(), $publication->policeReport, $publication);

        return redirect()
            ->route('simulation.lost-card.bundle.show', $bundle)
            ->with('status', 'تم إصدار حافظة مستندات بدل فاقد الموحدة بصيغة PDF بنجاح.');
    }

    public function showBundle(Request $request, SimulatedDocumentBundle $bundle)
    {
        $this->ensureEnabled();
        $this->authorizeOwnerOrStaff($request, $bundle->citizen_id);
        $bundle->load(['policeReport', 'publicationRequest']);

        return $this->privateView('simulations.lost-card.bundle-show', [
            'bundle' => $bundle,
            'currentStep' => 5,
        ]);
    }

    public function downloadBundlePdf(Request $request, SimulatedDocumentBundle $bundle)
    {
        $this->ensureEnabled();
        $this->authorizeOwnerOrStaff($request, $bundle->citizen_id);
        $bundle->load(['policeReport', 'publicationRequest']);

        if (! $bundle->pdf_path || ! Storage::disk('local')->exists($bundle->pdf_path)) {
            $path = $this->pdfService->generateUnifiedBundlePdf($bundle);
            $bundle->forceFill(['pdf_path' => $path])->save();
        }

        $inline = $request->boolean('preview');
        $bytes = Storage::disk('local')->get($bundle->pdf_path);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="'.rawurlencode($bundle->downloadFilename()).'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    private function ensureEnabled(): void
    {
        abort_unless(LostCardSimulationService::enabled(), 404);
    }

    private function authorizeOwnerOrStaff(Request $request, int $ownerId): void
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }
        if ($user->role === 'admin') {
            return;
        }
        abort_unless((int) $user->id === $ownerId, 403);
    }

    private function privateView(string $view, array $data)
    {
        return response()->view($view, $data)->header('Cache-Control', 'no-store, private');
    }
}
