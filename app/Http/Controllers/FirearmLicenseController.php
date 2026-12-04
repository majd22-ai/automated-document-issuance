<?php

namespace App\Http\Controllers;

use App\Models\CitizenDocument;
use App\Models\FirearmLicense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FirearmLicenseController extends Controller
{
    public function showPublic(string $token)
    {
        abort_unless(preg_match('/^[a-f0-9]{64}$/D', $token), 404);
        $license = FirearmLicense::where('verification_token_hash', hash('sha256', $token))->first();
        abort_unless($license && hash_equals($license->verification_token, $token), 404);

        return response()->view('public.firearm-licenses.verify', compact('license'))
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('X-Content-Type-Options', 'nosniff');
    }

    public function download(Request $request, string $id)
    {
        $document = $request->user()->role === 'citizen'
            ? $request->user()->documents()->where('document_type_code', 'firearm_license')->findOrFail($id)
            : CitizenDocument::where('document_type_code', 'firearm_license')->findOrFail($id);
        Gate::authorize('download', $document);
        $license = $document->firearmLicense;
        abort_unless($license, 404);
        $contents = $license->pdfContents();
        abort_if($contents === null, 409, 'ملف رخصة السلاح غير متاح أو تعذر التحقق من سلامته.');

        return response($contents, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="firearm-license-'.$license->license_number.'.pdf"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
