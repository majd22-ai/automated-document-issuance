<?php

namespace App\Services\Pdf\Renderers;

use App\Services\Pdf\Contracts\PdfRenderer;
use App\Services\Pdf\Contracts\PdfTemplateInterface;
use Illuminate\Support\Facades\File;
use Mpdf\Mpdf;

final class MpdfRenderer implements PdfRenderer
{
    public function render(string $html, PdfTemplateInterface $template): string
    {
        $tempDir = storage_path('app/mpdf-tmp');
        File::ensureDirectoryExists($tempDir);

        $paper = $template->paperSize();
        $orientation = strtoupper($template->orientation()) === 'L' ? 'L' : 'P';
        $margins = $template->marginsMm();

        // In mPDF, an array [w, h] with orientation 'L' swaps w/h; normalize so [width, height] matches physical card dimensions.
        $format = is_array($paper)
            ? ($orientation === 'L' ? [min($paper[0], $paper[1]), max($paper[0], $paper[1])] : $paper)
            : $paper;

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => $format,
            'orientation' => $orientation,
            'margin_top' => $margins['top'] ?? 10.0,
            'margin_right' => $margins['right'] ?? 10.0,
            'margin_bottom' => $margins['bottom'] ?? 10.0,
            'margin_left' => $margins['left'] ?? 10.0,
            'margin_header' => 0,
            'margin_footer' => 0,
            'tempDir' => $tempDir,
            'default_font' => 'xbriyaz',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'useSubstitutions' => true,
        ]);

        $mpdf->SetDirectionality('rtl');
        $mpdf->SetTitle('نموذج وثيقة تجريبية — منصة الإصدار الآلي');
        $mpdf->SetAuthor('منصة الإصدار الآلي للوثائق (محاكاة تعليمية)');
        $mpdf->SetWatermarkText($template->watermark(), 0.11);
        $mpdf->showWatermarkText = true;
        $mpdf->watermark_font = 'xbriyaz';

        // Extract inline base64 images into mPDF imageVars so large citizen photos do not trip pcre.backtrack_limit.
        $imageIndex = 0;
        $html = preg_replace_callback(
            '/data:image\/(?:png|jpeg|jpg|gif|webp|svg\+xml);base64,([A-Za-z0-9+\/=]+)/',
            function (array $matches) use ($mpdf, &$imageIndex): string {
                $decoded = base64_decode($matches[1], true);
                if ($decoded === false) {
                    return $matches[0];
                }
                $varName = 'inline_img_'.(++$imageIndex);
                $mpdf->imageVars[$varName] = $decoded;

                return 'var:'.$varName;
            },
            $html
        ) ?? $html;

        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }
}
