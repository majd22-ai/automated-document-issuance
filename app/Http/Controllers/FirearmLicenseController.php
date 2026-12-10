<?php

namespace App\Http\Controllers;

use App\Models\CitizenDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FirearmLicenseController extends Controller
{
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
