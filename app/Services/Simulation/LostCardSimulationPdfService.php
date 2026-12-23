<?php

namespace App\Services\Simulation;

use App\Models\SimulatedDocumentBundle;
use App\Models\SimulatedPoliceReport;
use App\Models\SimulatedPublicationRequest;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;

class LostCardSimulationPdfService
{
    public function generatePoliceReportPdf(SimulatedPoliceReport $report): string
    {
        $html = view('simulations.lost-card.pdf.police-report', compact('report'))->render();
        $bytes = $this->renderA4RtlPdf($html, 'محاكاة – غير رسمي', 'سند إثبات بلاغ فقدان بطاقة شخصية');
        $path = 'simulations/lost-card/reports/'.$report->report_number.'.pdf';
        Storage::disk('local')->put($path, $bytes);

        return $path;
    }

    public function generateNewspaperPdf(SimulatedPublicationRequest $publication): string
    {
        $publication->loadMissing('policeReport');
        $html = view('simulations.lost-card.pdf.newspaper-page', compact('publication'))->render();
        $bytes = $this->renderA4RtlPdf($html, 'محاكاة – غير صالح للاستخدام الرسمي', 'إعلان فقدان بطاقة شخصية — صحيفة الثورة (محاكاة)');
        $path = 'simulations/lost-card/newspapers/'.$publication->publication_register_number.'.pdf';
        Storage::disk('local')->put($path, $bytes);

        return $path;
    }

    public function generatePublicationCertificatePdf(SimulatedPublicationRequest $publication): string
    {
        $publication->loadMissing('policeReport');
        $html = view('simulations.lost-card.pdf.publication-certificate', compact('publication'))->render();
        $bytes = $this->renderA4RtlPdf($html, 'نموذج محاكاة – غير رسمي', 'إفادة محاكاة نشر إعلان فقدان بطاقة شخصية');
        $path = 'simulations/lost-card/certificates/'.$publication->publication_register_number.'.pdf';
        Storage::disk('local')->put($path, $bytes);

        return $path;
    }

    public function generateUnifiedBundlePdf(SimulatedDocumentBundle $bundle): string
    {
        $bundle->loadMissing(['policeReport', 'publicationRequest']);
        $report = $bundle->policeReport;
        $publication = $bundle->publicationRequest;
        $html = view('simulations.lost-card.pdf.bundle', compact('bundle', 'report', 'publication'))->render();
        $bytes = $this->renderA4RtlPdf($html, 'نموذج محاكاة – غير رسمي', 'حافظة مستندات بدل فاقد — '.$report->report_number);
        $path = 'simulations/lost-card/bundles/'.$bundle->bundle_number.'.pdf';
        Storage::disk('local')->put($path, $bytes);

        return $path;
    }

    public function renderA4RtlPdf(string $html, string $watermark, string $title): string
    {
        $tempDir = storage_path('app/mpdf-tmp');
        File::ensureDirectoryExists($tempDir);

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => 'P',
            'margin_top' => 14,
            'margin_right' => 14,
            'margin_bottom' => 14,
            'margin_left' => 14,
            'tempDir' => $tempDir,
            'default_font' => 'xbriyaz',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'useSubstitutions' => true,
        ]);

        $mpdf->SetDirectionality('rtl');
        $mpdf->SetTitle($title);
        $mpdf->SetAuthor('منصة الإصدار الآلي للوثائق (محاكاة تعليمية)');
        $mpdf->SetWatermarkText($watermark, 0.12);
        $mpdf->showWatermarkText = true;
        $mpdf->watermark_font = 'xbriyaz';
        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }
}
