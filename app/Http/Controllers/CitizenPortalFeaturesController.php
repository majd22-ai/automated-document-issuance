<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CitizenPortalFeaturesController extends Controller
{
    public function reports(Request $request): Response
    {
        $citizen = $request->user();
        $documents = $citizen->documents()->latest('id')->get();
        $applications = $citizen->serviceRequests()->latest('id')->take(25)->get();
        $appointments = $citizen->appointments()->with('slot')->latest('id')->take(15)->get();

        return response()->view('citizen.reports', compact('citizen', 'documents', 'applications', 'appointments'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function family(Request $request): Response
    {
        $citizen = $request->user();
        $members = collect();

        if ($citizen->mock_person_id && Schema::hasTable('mock_civil_persons')) {
            $person = DB::table('mock_civil_persons')->where('id', $citizen->mock_person_id)->first();
            if ($person && property_exists($person, 'family_id') && $person->family_id) {
                $members = DB::table('mock_civil_persons')
                    ->where('family_id', $person->family_id)
                    ->where('id', '!=', $person->id)
                    ->get(['id', 'name', 'national_id', 'birth_date', 'birth_place', 'family_role']);
            }
        }

        $familyRequests = $citizen->serviceRequests()
            ->whereIn('service_code', ['birth-certificate-first-issue', 'family-record-issuance', 'death-certificate-first-issue'])
            ->latest('id')
            ->get();

        return response()->view('citizen.family', compact('citizen', 'members', 'familyRequests'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function vehicles(Request $request): Response
    {
        $citizen = $request->user();
        $trafficDocuments = $citizen->documents()
            ->whereIn('document_type_code', ['driving_license', 'vehicle_registration', 'vehicle_transfer', 'traffic_violation'])
            ->latest('id')
            ->get();

        $trafficRequests = $citizen->serviceRequests()
            ->whereIn('service_code', [
                'license-first-issue',
                'license-renewal',
                'license-lost-replacement',
                'vehicle-registration-renewal',
                'vehicle-ownership-transfer',
                'traffic-violations-inquiry',
            ])
            ->latest('id')
            ->get();

        $assessments = Schema::hasTable('citizen_service_assessments')
            ? DB::table('citizen_service_assessments')
                ->where('user_id', $citizen->id)
                ->where('is_blocked', true)
                ->get()
            : collect();

        return response()->view('citizen.vehicles', compact('citizen', 'trafficDocuments', 'trafficRequests', 'assessments'))
            ->header('Cache-Control', 'no-store, private');
    }
}
