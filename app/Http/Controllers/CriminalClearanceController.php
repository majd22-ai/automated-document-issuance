<?php

namespace App\Http\Controllers;

use App\Models\CitizenDocument;
use App\Models\CriminalClearance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CriminalClearanceController extends Controller
{
    public function showPublic(string $token)
    {
        abort_unless(preg_match('/^[a-f0-9]{64}$/D', $token), 404);
        $clearance = CriminalClearance::where('verification_token_hash', hash('sha256', $token))->first();
        abort_unless($clearance && hash_equals($clearance->verification_token, $token), 404);

        return response()->view('public.criminal-clearances.verify', compact('clearance'))
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('X-Content-Type-Options', 'nosniff');
    }

    public function download(Request $request, string $id)
    {
        $document = $request->user()->role === 'citizen'
            ? $request->user()->documents()->where('document_type_code', 'criminal_clearance')->findOrFail($id)
            : CitizenDocument::where('document_type_code', 'criminal_clearance')->findOrFail($id);
        Gate::authorize('download', $document);
        $clearance = $document->criminalClearance;
        abort_unless($clearance, 404);
        $contents = $clearance->pdfContents();
        abort_if($contents === null, 409, 'ملف شهادة خلو السوابق غير متاح أو تعذر التحقق من سلامته.');

        return response($contents, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="criminal-clearance-'.$clearance->certificate_number.'.pdf"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
