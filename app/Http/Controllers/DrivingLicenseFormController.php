<?php

namespace App\Http\Controllers;

use App\Models\CitizenServiceRequest;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use App\Services\Registration\MockCivilSystems;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DrivingLicenseFormController extends Controller
{
    public function download(Request $request, string $id)
    {
        $application = $request->user()->serviceRequests()->where('service_code', 'license-first-issue')->findOrFail($id);
        Gate::authorize('view', $application);
        abort_unless($application->submitted_at, 404);
        $application->load(['citizen', 'service', 'examinations', 'drivingTestAttempts', 'reviewDecisions.actor']);
        $civilIdentity = MockCivilSystems::enabled() && $application->citizen->mock_person_id
            ? DB::table('mock_civil_persons')->where('id', $application->citizen->mock_person_id)->first(['birth_date', 'birth_place'])
            : null;
        $showMedicalDetails = $request->user()->role === 'citizen'
            || $request->user()->canReviewService($application->government_service_id, 'can_manage_medical');
        $qrCode = Builder::create()->writer(new SvgWriter)
            ->data('محاكاة طلب رخصة قيادة '.$application->reference)
            ->size(120)->margin(2)->build()->getDataUri();
        $pdf = app('dompdf.wrapper')->loadView('driving-license.form-pdf', compact('application', 'qrCode', 'civilIdentity', 'showMedicalDetails'))
            ->setPaper('a4', 'portrait')->setOptions(['isRemoteEnabled' => false]);

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="driving-license-'.$application->reference.'.pdf"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
