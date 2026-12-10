<?php

namespace App\Http\Controllers;

use App\Models\CitizenDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SecurityStatementController extends Controller
{
    public function download(Request $request, string $id)
    {
        $document = $request->user()->role === 'citizen'
            ? $request->user()->documents()->where('document_type_code', 'security_statement')->findOrFail($id)
            : CitizenDocument::where('document_type_code', 'security_statement')->findOrFail($id);
        Gate::authorize('download', $document);
        $statement = $document->securityStatement;
        abort_unless($statement, 404);
        $contents = $statement->pdfContents();
        abort_if($contents === null, 409, 'ملف الإفادة الأمنية غير متاح أو تعذر التحقق من سلامته.');

        return response($contents, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="security-statement-'.$statement->statement_number.'.pdf"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
