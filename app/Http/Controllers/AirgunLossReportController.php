<?php

namespace App\Http\Controllers;

use App\Models\CitizenDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AirgunLossReportController extends Controller
{
    public function download(Request $request, string $id)
    {
        $document = $request->user()->role === 'citizen'
            ? $request->user()->documents()->where('document_type_code', 'airgun_loss_report')->findOrFail($id)
            : CitizenDocument::where('document_type_code', 'airgun_loss_report')->findOrFail($id);
        Gate::authorize('download', $document);
        $report = $document->airgunLossReport;
        abort_unless($report, 404);
        $contents = $report->pdfContents();
        abort_if($contents === null, 409, 'ملف محضر بلاغ فقدان/تلف رخصة السلاح الهوائي غير متاح أو تعذر التحقق من سلامته.');

        return response($contents, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="airgun-loss-report-'.$report->report_number.'.pdf"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
