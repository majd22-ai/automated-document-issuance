<?php

namespace App\Http\Controllers;

use App\Enums\ServiceRequestStatus;
use App\Http\Requests\DocumentCommandRequest;
use App\Http\Requests\IssueDocumentRequest;
use App\Models\CitizenAttachment;
use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\DocumentDelivery;
use App\Services\DocumentRenewal;
use App\Services\Issuance\IssueDocuments;
use App\Services\Issuance\ManageDocuments;
use App\Services\Operations\LockedRequest;
use App\Services\Pdf\Contracts\PdfRenderer;
use App\Services\Pdf\DocumentDataPreparer;
use App\Services\Pdf\DocumentTemplateManager;
use App\Services\Pdf\DocumentVersionService;
use App\Services\Pdf\PdfGenerator;
use App\Services\Pdf\QrCodeService;
use App\Services\Review\ReviewSnapshot;
use App\Services\ServiceEligibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DocumentIssuanceController extends Controller
{
    private function serviceIds(Request $request, array $abilities)
    {
        return $request->user()->reviewPermissions()->where(function ($query) use ($abilities) {
            foreach ($abilities as $ability) {
                $query->orWhere($ability, true);
            }
        })->pluck('government_service_id');
    }

    public function index(Request $request)
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'page' => ['sometimes', 'integer', 'min:1']]);
        $applications = CitizenServiceRequest::with(['citizen', 'service', 'issuedDocument'])->whereIn('government_service_id', $this->serviceIds($request, ['can_issue']))
            ->whereDoesntHave('passportApplication')
            ->whereIn('status', ['approved', 'processing', 'completed'])->when($filters['search'] ?? null, fn ($q, $term) => $q->where('reference', $term))->latest('id')->paginate(15)->withQueryString();

        return response()->view('employee.issuance.index', compact('applications'))->header('Cache-Control', 'no-store, private');
    }

    public function review(Request $request, string $id, ServiceEligibility $eligibility)
    {
        return app(LockedRequest::class)->run($request->user(), CitizenServiceRequest::findOrFail($id), 'issueDocument', function ($actor, $owner, $service, $application) use ($eligibility) {
            auth()->setUser($actor);
            $application->setRelation('citizen', $owner);
            $application->setRelation('service', $service);
            $report = $eligibility->evaluate($owner, $service, $application, ServiceRequestStatus::Processing);
            $fingerprint = app(ReviewSnapshot::class)->fingerprint($application);
            $previous = $owner->documents()->where('document_type_code', $service->document_type)->whereDoesntHave('successor')->orderByDesc('issued_at')->get();

            return response(view('employee.issuance.review', compact('application', 'report', 'fingerprint', 'previous'))->render())->header('Cache-Control', 'no-store, private');
        });
    }

    public function issue(IssueDocumentRequest $request, string $id, IssueDocuments $issuance)
    {
        $document = $issuance->issue($request->user(), CitizenServiceRequest::findOrFail($id), $request->validated());

        return redirect()->route('employee.documents.show', $document->id)->with('status', 'تم إصدار سجل داخلي للوثيقة وربطه بالطلب. لا يمثل اعتمادًا حكوميًا.');
    }

    private function document(Request $request, string $id): CitizenDocument
    {
        $document = $request->user()->role === 'citizen' ? $request->user()->documents()->findOrFail($id) : CitizenDocument::findOrFail($id);
        Gate::authorize('view', $document);

        return $document;
    }

    public function show(Request $request, string $id)
    {
        $document = $this->document($request, $id);
        $document->load(['delivery', 'previousDocument', 'successor', 'events', 'application', 'issuer', 'birthCertificate']);
        $latestPdf = app(DocumentVersionService::class)->latestPdf($document);

        return response()->view('documents.show', compact('document', 'latestPdf'))->header('Cache-Control', 'no-store, private');
    }

    public function preview(Request $request, string $id)
    {
        $document = $this->document($request, $id);
        $bytes = $this->resolvePdfBytes($document);
        if ($bytes !== null) {
            return response($bytes, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="document-'.$document->document_number.'.pdf"',
                'Cache-Control' => 'no-store, private',
                'X-Content-Type-Options' => 'nosniff',
                'Referrer-Policy' => 'no-referrer',
            ]);
        }

        $html = app(DocumentVersionService::class)->latestHtml($document)?->contents();
        abort_if($html === null, 409, 'الوثيقة غير متوفرة للمعاينة أو تعذر التحقق من سلامتها.');

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "sandbox; default-src 'none'; img-src data:; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'",
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    public function electronicCard(Request $request, string $id)
    {
        $document = $this->document($request, $id);
        abort_unless(
            $document->issued_by !== null
            && $document->status === 'active'
            && $document->document_type_code === 'identity'
            && in_array($document->application?->service_code, ['identity-renewal', 'identity-lost'], true),
            404
        );
        $copy = $document->copies()->latest('id')->first();
        abort_if(! $copy || $copy->contents() === null, 404, 'النسخة الإلكترونية للبطاقة غير متوفرة.');

        $identityPhoto = null;
        $snapshot = $document->holder_snapshot['identity_card_photo'] ?? null;
        if ($snapshot && ! empty($snapshot['attachment_id'])) {
            $photo = CitizenAttachment::find($snapshot['attachment_id']);
            if ($photo && $photo->user_id === $document->user_id && $photo->citizen_service_request_id === $document->citizen_service_request_id
                && in_array($photo->mime_type, ['image/png', 'image/jpeg'], true)
                && hash_equals((string) ($snapshot['sha256'] ?? ''), (string) $photo->sha256)
                && $photo->intact()) {
                $identityPhoto = 'data:'.$photo->mime_type.';base64,'.base64_encode(Storage::disk('attachments')->get($photo->storage_path));
            }
        }

        $document->load(['previousDocument', 'application']);
        $isEmployee = $request->user()->role === 'employee';

        return response()->view('documents.electronic-identity-card', compact('document', 'identityPhoto', 'isEmployee'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function download(Request $request, string $id)
    {
        $document = $this->document($request, $id);
        Gate::authorize('download', $document);

        if ($request->query('format') !== 'html') {
            $pdfBytes = $this->resolvePdfBytes($document);
            if ($pdfBytes !== null) {
                return response($pdfBytes, 200, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'attachment; filename="document-'.$document->document_number.'.pdf"',
                    'Cache-Control' => 'no-store, private',
                    'X-Content-Type-Options' => 'nosniff',
                    'Content-Security-Policy' => "default-src 'none'; sandbox",
                    'Referrer-Policy' => 'no-referrer',
                ]);
            }
        }

        if ($document->document_type_code === 'birth_certificate') {
            return app(BirthCertificateController::class)->download($request, $document->id);
        }

        $bytes = app(DocumentVersionService::class)->latestHtml($document)?->contents()
            ?? $document->copies()->latest('id')->first()?->contents();
        if ($bytes === null) {
            return response('النسخة الإلكترونية مفقودة أو غير سليمة؛ اطلب إعادة إنشائها من الموظف المختص.', 409, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff']);
        }

        return response($bytes, 200, ['Content-Type' => 'text/html; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="internal-document-'.$document->id.'.html"', 'Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "sandbox; default-src 'none'; img-src data:; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'", 'Referrer-Policy' => 'no-referrer']);
    }

    public function identityCardPdf(Request $request, string $id)
    {
        $document = $request->user()->documents()->findOrFail($id);
        Gate::authorize('view', $document);
        abort_unless($document->document_type_code === 'identity' && $document->status === 'active'
            && (($document->application?->service_code === 'identity-first-issue' && isset($document->holder_snapshot['identity_card_photo']))
                || ($document->application?->service_code === 'identity-lost' && ($document->holder_snapshot['replacement'] ?? false))), 404);

        $bytes = $this->resolvePdfBytes($document);
        if ($bytes === null && app(DocumentTemplateManager::class)->supports('identity')) {
            $bytes = app(PdfGenerator::class)->generate($document, 'identity', $request->user())->contents();
        }
        abort_if($bytes === null, 409, 'نسخة البطاقة غير متوفرة أو تالفة.');

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="identity-card-'.$document->id.'.pdf"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    private function resolvePdfBytes(CitizenDocument $document): ?string
    {
        $versions = app(DocumentVersionService::class);
        $pdfCopy = $versions->latestPdf($document);
        if ($pdfCopy) {
            return $pdfCopy->contents();
        }

        if ($document->document_type_code === 'birth_certificate' && $document->birthCertificate) {
            return $document->birthCertificate->pdfContents();
        }

        if ($document->application && DocumentRenewal::applies($document->application)
            && app(DocumentTemplateManager::class)->supports((string) $document->document_type_code)
            && $versions->latestHtml($document)?->contents() !== null) {
            // Render legacy renewal record cleanly with mPDF without mutating immutable copies.
            $data = app(DocumentDataPreparer::class)->prepare($document);
            if (filled($data['verification_url'] ?? null)) {
                $data['qr_code'] = app(QrCodeService::class)->dataUri($data['verification_url']);
            }
            $template = app(DocumentTemplateManager::class)->resolve((string) $document->document_type_code);

            return app(PdfRenderer::class)->render(view($template->view(), $data)->render(), $template);
        }

        return null;
    }

    public function deliveries(Request $request)
    {
        $filters = $request->validate(['status' => ['nullable', Rule::in(array_keys(DocumentDelivery::LABELS))], 'page' => ['sometimes', 'integer', 'min:1']]);
        $documents = CitizenDocument::with(['citizen', 'delivery'])->whereIn('government_service_id', $this->serviceIds($request, ['can_deliver']))->whereNotNull('issued_by')
            ->when($filters['status'] ?? null, fn ($q, $state) => $q->whereHas('delivery', fn ($d) => $d->where('status', $state)))->latest('id')->paginate(15)->withQueryString();

        return response()->view('employee.deliveries.index', compact('documents'))->header('Cache-Control', 'no-store, private');
    }

    public function choose(DocumentCommandRequest $request, string $id, ManageDocuments $documents)
    {
        $document = $this->document($request, $id);
        $documents->choose($request->user(), $document, $request->validated());

        return back()->with('status', 'حُفظت طريقة الاستلام. التوصيل يسجل داخليًا ولا يوجد تتبع من شركة خارجية.');
    }

    public function status(DocumentCommandRequest $request, string $id, ManageDocuments $documents)
    {
        $document = $this->document($request, $id);
        $documents->status($request->user(), $document, $request->validated());

        return back()->with('status', 'تم تسجيل حالة التسليم والتحقق من شروط إكمال الطلب.');
    }

    public function regenerate(DocumentCommandRequest $request, string $id, ManageDocuments $documents)
    {
        $document = $this->document($request, $id);
        $documents->regenerate($request->user(), $document, $request->validated());

        return back()->with('status', 'تم إنشاء نسخة إلكترونية جديدة مع حفظ تاريخ النسخ السابقة.');
    }
}
