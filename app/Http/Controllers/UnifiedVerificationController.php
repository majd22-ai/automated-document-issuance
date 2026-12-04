<?php

namespace App\Http\Controllers;

use App\Models\AirgunLossReport;
use App\Models\BirthCertificate;
use App\Models\CitizenDocument;
use App\Models\CriminalClearance;
use App\Models\FirearmLicense;
use App\Models\SecurityStatement;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class UnifiedVerificationController extends Controller
{
    public function index(Request $request): Response
    {
        $query = trim((string) $request->query('code', ''));
        $result = $query !== '' ? $this->lookup($query) : null;

        return response()->view('public.verify', compact('query', 'result'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function verify(Request $request): Response
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'min:3', 'max:120'],
        ]);

        $query = trim($validated['code']);
        $result = $this->lookup($query);

        return response()->view('public.verify', compact('query', 'result'))
            ->header('Cache-Control', 'no-store, private');
    }

    private function lookup(string $code): ?array
    {
        if (preg_match('/^[a-f0-9]{64}$/i', $code)) {
            $token = strtolower($code);
            $models = [
                ['class' => BirthCertificate::class, 'type' => 'شهادة ميلاد', 'number_col' => 'certificate_number'],
                ['class' => CriminalClearance::class, 'type' => 'شهادة خلو سوابق', 'number_col' => 'certificate_number'],
                ['class' => FirearmLicense::class, 'type' => 'رخصة سلاح', 'number_col' => 'license_number'],
                ['class' => AirgunLossReport::class, 'type' => 'بلاغ فقدان/تلف رخصة سلاح هوائي', 'number_col' => 'report_number'],
                ['class' => SecurityStatement::class, 'type' => 'إفادة أمنية', 'number_col' => 'statement_number'],
            ];
            foreach ($models as $entry) {
                $record = $entry['class']::where('verification_token', $token)->with('document.citizen')->first();
                if ($record && $record->document) {
                    $doc = $record->document;

                    return [
                        'found' => true,
                        'document_type' => $doc->document_type ?: $entry['type'],
                        'document_number' => $record->{$entry['number_col']} ?? $doc->document_number,
                        'holder_name' => $doc->holder_snapshot['name'] ?? $doc->citizen?->name ?? 'غير مسجل',
                        'status_label' => $doc->validityLabel(),
                        'is_valid' => $doc->status === 'active' && ! $doc->expires_at?->lt(today()),
                        'issued_at' => $doc->issued_at?->format('Y-m-d') ?? 'غير مسجل',
                        'expires_at' => $doc->expires_at?->format('Y-m-d') ?? 'بدون تاريخ انتهاء',
                    ];
                }
            }
        }

        $doc = CitizenDocument::where('document_number', $code)->with('citizen')->first();
        if (! $doc) {
            return ['found' => false];
        }

        return [
            'found' => true,
            'document_type' => $doc->document_type,
            'document_number' => $doc->document_number,
            'holder_name' => $doc->holder_snapshot['name'] ?? $doc->citizen?->name ?? 'غير مسجل',
            'status_label' => $doc->validityLabel(),
            'is_valid' => $doc->status === 'active' && ! $doc->expires_at?->lt(today()),
            'issued_at' => $doc->issued_at?->format('Y-m-d') ?? 'غير مسجل',
            'expires_at' => $doc->expires_at?->format('Y-m-d') ?? 'بدون تاريخ انتهاء',
        ];
    }
}
