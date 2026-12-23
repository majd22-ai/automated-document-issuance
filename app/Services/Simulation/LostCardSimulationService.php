<?php

namespace App\Services\Simulation;

use App\Models\SimulatedDocumentBundle;
use App\Models\SimulatedPoliceReport;
use App\Models\SimulatedPublicationRequest;
use App\Models\User;
use App\Services\Oversight\AuditTrail;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LostCardSimulationService
{
    public const DEFAULT_POLICE_STATION = 'قسم شرطة السبعين النموذجي – بيئة محاكاة';

    public function __construct(
        private readonly LostCardSimulationPdfService $pdfService,
    ) {}

    public static function enabled(): bool
    {
        return ! app()->environment('production');
    }

    /**
     * Stage 1: Create a simulated police loss report with DB-generated unique number & PDF.
     */
    public function createPoliceReport(User $citizen, array $data): SimulatedPoliceReport
    {
        $idempotencyKey = isset($data['idempotency_key']) && is_string($data['idempotency_key']) && trim($data['idempotency_key']) !== ''
            ? trim($data['idempotency_key'])
            : null;

        if ($idempotencyKey) {
            $existing = SimulatedPoliceReport::where('citizen_id', $citizen->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        $report = $this->runWithUniqueRetry(function () use ($citizen, $data, $idempotencyKey): SimulatedPoliceReport {
            return DB::transaction(function () use ($citizen, $data, $idempotencyKey): SimulatedPoliceReport {
                $reportNumber = $this->nextSequenceNumber(
                    SimulatedPoliceReport::class,
                    'report_number',
                    'SIM-POL'
                );

                $station = trim((string) ($data['police_station_name'] ?? '')) ?: self::DEFAULT_POLICE_STATION;

                return SimulatedPoliceReport::create([
                    'report_number' => $reportNumber,
                    'citizen_id' => $citizen->id,
                    'citizen_name' => trim($data['citizen_name']),
                    'national_number' => filled($data['national_number'] ?? null) ? trim((string) $data['national_number']) : null,
                    'residence' => trim($data['residence']),
                    'loss_date' => $data['loss_date'],
                    'loss_location' => trim($data['loss_location']),
                    'loss_circumstances' => filled($data['loss_circumstances'] ?? null) ? trim((string) $data['loss_circumstances']) : null,
                    'additional_details' => filled($data['additional_details'] ?? null) ? trim((string) $data['additional_details']) : null,
                    'police_station_name' => $station,
                    'report_date' => now(),
                    'report_status' => SimulatedPoliceReport::STATUS_REGISTERED,
                    'idempotency_key' => $idempotencyKey,
                ]);
            });
        });

        $pdfPath = $this->pdfService->generatePoliceReportPdf($report);
        $report->forceFill(['report_pdf_path' => $pdfPath])->save();

        return $report->fresh();
    }

    /**
     * Stage 2 Gate: Server-side lookup & ownership verification of a police report number.
     */
    public function verifyPoliceReportForPublication(User $citizen, string $reportNumber): SimulatedPoliceReport
    {
        $normalized = strtoupper(trim($reportNumber));
        $report = SimulatedPoliceReport::where('report_number', $normalized)->first();

        if (! $report) {
            throw ValidationException::withMessages([
                'police_report_number' => 'لا يوجد بلاغ فقدان مسجل بهذا الرقم. يرجى تقديم بلاغ فقدان البطاقة في خدمة محاكاة قسم الشرطة أولاً',
            ]);
        }

        if ((int) $report->citizen_id !== (int) $citizen->id) {
            throw ValidationException::withMessages([
                'police_report_number' => 'رقم البلاغ لا يتطابق مع بيانات صاحب الطلب',
            ]);
        }

        return $report;
    }

    /**
     * Stage 2-4: Create a simulated Al-Thawra publication request + newspaper & certificate PDFs.
     */
    public function createPublicationRequest(User $citizen, SimulatedPoliceReport $report, array $data): SimulatedPublicationRequest
    {
        if ((int) $report->citizen_id !== (int) $citizen->id) {
            throw ValidationException::withMessages([
                'police_report_number' => 'رقم البلاغ لا يتطابق مع بيانات صاحب الطلب',
            ]);
        }

        $idempotencyKey = isset($data['idempotency_key']) && is_string($data['idempotency_key']) && trim($data['idempotency_key']) !== ''
            ? trim($data['idempotency_key'])
            : null;

        if ($idempotencyKey) {
            $existing = SimulatedPublicationRequest::where('citizen_id', $citizen->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        $publication = $this->runWithUniqueRetry(function () use ($citizen, $report, $data, $idempotencyKey): SimulatedPublicationRequest {
            return DB::transaction(function () use ($citizen, $report, $data, $idempotencyKey): SimulatedPublicationRequest {
                $requestNumber = $this->nextSequenceNumber(
                    SimulatedPublicationRequest::class,
                    'request_number',
                    'SIM-PUB'
                );
                $registerNumber = $this->nextSequenceNumber(
                    SimulatedPublicationRequest::class,
                    'publication_register_number',
                    'SIM-TH'
                );

                return SimulatedPublicationRequest::create([
                    'request_number' => $requestNumber,
                    'police_report_id' => $report->id,
                    'citizen_id' => $citizen->id,
                    'citizen_name' => $report->citizen_name,
                    'card_number' => filled($data['card_number'] ?? null) ? trim((string) $data['card_number']) : $report->national_number,
                    'card_issue_date' => filled($data['card_issue_date'] ?? null) ? $data['card_issue_date'] : null,
                    'card_issue_governorate' => trim((string) $data['card_issue_governorate']),
                    'loss_date' => $report->loss_date,
                    'loss_location' => $report->loss_location,
                    'police_report_number' => $report->report_number,
                    'police_station_name' => $report->police_station_name,
                    'phone_number' => trim((string) $data['phone_number']),
                    'publication_register_number' => $registerNumber,
                    'submission_date' => now(),
                    'simulated_publication_date' => now()->toDateString(),
                    'request_status' => SimulatedPublicationRequest::STATUS_PUBLISHED,
                    'idempotency_key' => $idempotencyKey,
                ]);
            });
        });

        $newspaperPath = $this->pdfService->generateNewspaperPdf($publication);
        $certificatePath = $this->pdfService->generatePublicationCertificatePdf($publication);

        $publication->forceFill([
            'newspaper_pdf_path' => $newspaperPath,
            'publication_certificate_pdf_path' => $certificatePath,
        ])->save();

        return $publication->fresh(['policeReport']);
    }

    /**
     * Stage 5: Issue or retrieve the unified 2-page PDF bundle (never regenerates numbers).
     */
    public function issueOrGetBundle(User $citizen, SimulatedPoliceReport $report, SimulatedPublicationRequest $publication): SimulatedDocumentBundle
    {
        if ((int) $report->citizen_id !== (int) $citizen->id
            || (int) $publication->citizen_id !== (int) $citizen->id
            || (int) $publication->police_report_id !== (int) $report->id) {
            abort(403, 'لا يمكن إصدار حافظة لمستندات غير مترابطة أو غير مملوكة لك.');
        }

        $existing = SimulatedDocumentBundle::where('police_report_id', $report->id)
            ->where('publication_request_id', $publication->id)
            ->first();

        if ($existing) {
            if (! $existing->pdf_path || ! Storage::disk('local')->exists($existing->pdf_path)) {
                $path = $this->pdfService->generateUnifiedBundlePdf($existing);
                $existing->forceFill(['pdf_path' => $path])->save();
            }

            return $existing->fresh(['policeReport', 'publicationRequest']);
        }

        $bundle = $this->runWithUniqueRetry(function () use ($citizen, $report, $publication): SimulatedDocumentBundle {
            return DB::transaction(function () use ($citizen, $report, $publication): SimulatedDocumentBundle {
                $bundleNumber = $this->nextSequenceNumber(
                    SimulatedDocumentBundle::class,
                    'bundle_number',
                    'SIM-BND'
                );

                return SimulatedDocumentBundle::create([
                    'citizen_id' => $citizen->id,
                    'police_report_id' => $report->id,
                    'publication_request_id' => $publication->id,
                    'bundle_number' => $bundleNumber,
                ]);
            });
        });

        $pdfPath = $this->pdfService->generateUnifiedBundlePdf($bundle);
        $bundle->forceFill(['pdf_path' => $pdfPath])->save();

        return $bundle->fresh(['policeReport', 'publicationRequest']);
    }

    /**
     * Stage 6: Strict server-side verification of report + publication numbers for Lost/Damaged ID Card service.
     *
     * @return array{report: SimulatedPoliceReport, publication: SimulatedPublicationRequest, bundle: ?SimulatedDocumentBundle}
     */
    public function verifyDocumentsForReplacement(User $citizen, string $reportNumber, string $publicationRegisterNumber): array
    {
        $reportCode = strtoupper(trim($reportNumber));
        $pubCode = strtoupper(trim($publicationRegisterNumber));

        $report = SimulatedPoliceReport::where('report_number', $reportCode)->first();
        if (! $report) {
            throw ValidationException::withMessages([
                'police_report_number' => 'يجب تقديم بلاغ فقدان البطاقة في خدمة محاكاة قسم الشرطة أولاً',
            ]);
        }

        if ((int) $report->citizen_id !== (int) $citizen->id) {
            throw ValidationException::withMessages([
                'police_report_number' => 'بيانات المستندات لا تتطابق مع بيانات صاحب المعاملة',
            ]);
        }

        if ($report->report_status !== SimulatedPoliceReport::STATUS_REGISTERED) {
            throw ValidationException::withMessages([
                'police_report_number' => 'حالة بلاغ الفقدان غير صالحة لاستكمال المعاملة',
            ]);
        }

        $publication = SimulatedPublicationRequest::where('publication_register_number', $pubCode)->first();
        if (! $publication) {
            throw ValidationException::withMessages([
                'publication_register_number' => 'يجب إكمال محاكاة نشر إعلان فقدان البطاقة في صحيفة الثورة أولاً',
            ]);
        }

        if ((int) $publication->citizen_id !== (int) $citizen->id) {
            throw ValidationException::withMessages([
                'publication_register_number' => 'بيانات المستندات لا تتطابق مع بيانات صاحب المعاملة',
            ]);
        }

        if ((int) $publication->police_report_id !== (int) $report->id) {
            throw ValidationException::withMessages([
                'publication_register_number' => 'رقم قيد النشر غير مرتبط ببلاغ الفقدان المدخل',
            ]);
        }

        if ($publication->request_status !== SimulatedPublicationRequest::STATUS_PUBLISHED) {
            throw ValidationException::withMessages([
                'publication_register_number' => 'حالة طلب النشر غير مكتملة بعد',
            ]);
        }

        $bundle = SimulatedDocumentBundle::where('police_report_id', $report->id)
            ->where('publication_request_id', $publication->id)
            ->first();

        return [
            'report' => $report,
            'publication' => $publication,
            'bundle' => $bundle,
        ];
    }

    public function regeneratePublicationDocuments(User $admin, SimulatedPublicationRequest $publication): void
    {
        $newspaperPath = $this->pdfService->generateNewspaperPdf($publication);
        $certificatePath = $this->pdfService->generatePublicationCertificatePdf($publication);
        $publication->forceFill([
            'newspaper_pdf_path' => $newspaperPath,
            'publication_certificate_pdf_path' => $certificatePath,
        ])->save();

        app(AuditTrail::class)->record(
            'simulation.publication.regenerated',
            'simulated_publication_request',
            $publication->id,
            $admin,
            'success',
            ['action' => 'regenerate_publication']
        );
    }

    public function regenerateBundleDocument(User $admin, SimulatedDocumentBundle $bundle): void
    {
        $path = $this->pdfService->generateUnifiedBundlePdf($bundle);
        $bundle->forceFill(['pdf_path' => $path])->save();

        app(AuditTrail::class)->record(
            'simulation.bundle.regenerated',
            'simulated_document_bundle',
            $bundle->id,
            $admin,
            'success',
            ['action' => 'regenerate_bundle']
        );
    }

    private function nextSequenceNumber(string $modelClass, string $column, string $prefix): string
    {
        $year = now()->format('Y');
        $like = $prefix.'-'.$year.'-%';
        $latest = $modelClass::query()
            ->where($column, 'like', $like)
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value($column);

        $next = 1;
        if (is_string($latest) && preg_match('/(\d+)$/', $latest, $m)) {
            $next = ((int) $m[1]) + 1;
        }

        return sprintf('%s-%s-%06d', $prefix, $year, $next);
    }

    private function runWithUniqueRetry(callable $callback): mixed
    {
        $attempts = 0;
        while (true) {
            try {
                return $callback();
            } catch (QueryException $e) {
                $attempts++;
                if ($attempts >= 5) {
                    throw $e;
                }
                usleep(50000);
            }
        }
    }
}
