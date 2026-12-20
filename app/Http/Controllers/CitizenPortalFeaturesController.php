<?php

namespace App\Http\Controllers;

use App\Models\CitizenDependent;
use App\Models\CitizenVehicle;
use App\Models\TrafficViolation;
use App\Services\Notifications\CitizenUpdates;
use App\Services\Pdf\QrCodeService;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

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

    public function digitalDocuments(Request $request): Response
    {
        $citizen = $request->user();
        $qrService = app(QrCodeService::class);
        $documents = $citizen->documents()->latest('id')->get()->map(function ($doc) {
            $verifyUrl = $doc->verification_token
                ? route('documents.verify', ['token' => $doc->verification_token])
                : route('public.verify', ['code' => $doc->document_number]);
            $doc->qr_data_uri = Builder::create()->writer(new SvgWriter)
                ->data($verifyUrl)
                ->size(110)->margin(2)->build()->getDataUri();

            return $doc;
        });

        $accountQr = Builder::create()->writer(new SvgWriter)
            ->data(route('public.verify', ['code' => $citizen->nationalIdentity() ?: ('ACC-'.$citizen->id)]))
            ->size(110)->margin(2)->build()->getDataUri();

        return response()->view('citizen.digital-documents', compact('citizen', 'documents', 'accountQr'))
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

        $dependents = Schema::hasTable('citizen_dependents')
            ? CitizenDependent::where('user_id', $citizen->id)->latest('id')->get()
            : collect();

        $familyRequests = $citizen->serviceRequests()
            ->whereIn('service_code', ['birth-certificate-first-issue', 'family-record-issuance', 'death-certificate-first-issue'])
            ->latest('id')
            ->get();

        return response()->view('citizen.family', compact('citizen', 'members', 'dependents', 'familyRequests'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function storeDependent(Request $request, CitizenUpdates $updates): RedirectResponse
    {
        $citizen = $request->user();
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'relation' => ['required', 'string', 'max:60'],
            'identity_number' => ['required', 'string', 'max:50'],
            'birth_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'nationality' => ['nullable', 'string', 'max:80'],
            'document_type' => ['nullable', 'string', 'max:100'],
            'document_expiry' => ['nullable', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $dependent = CitizenDependent::create([
            'user_id' => $citizen->id,
            'full_name' => $data['full_name'],
            'relation' => $data['relation'],
            'identity_number' => $data['identity_number'],
            'birth_date' => $data['birth_date'],
            'nationality' => ! empty($data['nationality']) ? $data['nationality'] : 'يمني',
            'document_type' => ! empty($data['document_type']) ? $data['document_type'] : 'هوية تابع / شهادة ميلاد',
            'document_expiry' => $data['document_expiry'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        $updates->notify(
            $citizen,
            'dependent:added:'.$dependent->id,
            'dependent_added',
            'تم إضافة تابع جديد إلى سجلك',
            'تم تسجيل التابع ('.$dependent->full_name.') بنجاح في قائمة التابعين.',
        );

        return redirect()->route('citizen.family')->with('status', 'تمت إضافة التابع وحفظ بياناته بنجاح.');
    }

    public function updateDependent(Request $request, int $id): RedirectResponse
    {
        $dependent = CitizenDependent::where('user_id', $request->user()->id)->findOrFail($id);
        $data = $request->validate([
            'relation' => ['required', 'string', 'max:60'],
            'document_type' => ['nullable', 'string', 'max:80'],
            'document_expiry' => ['nullable', 'date'],
        ]);
        $dependent->update([
            'relation' => trim($data['relation']),
            'document_type' => $data['document_type'] ? trim($data['document_type']) : $dependent->document_type,
            'document_expiry' => $data['document_expiry'] ?: null,
        ]);

        return redirect()->route('citizen.family')->with('status', 'تم تحديث بيانات التابع بنجاح.');
    }

    public function destroyDependent(Request $request, int $id): RedirectResponse
    {
        $dependent = CitizenDependent::where('user_id', $request->user()->id)->findOrFail($id);
        $dependent->delete();

        return redirect()->route('citizen.family')->with('status', 'تم حذف سجل التابع بنجاح.');
    }

    public function vehicles(Request $request): Response
    {
        $citizen = $request->user();
        $vehicles = Schema::hasTable('citizen_vehicles')
            ? CitizenVehicle::where('user_id', $citizen->id)->latest('id')->get()
            : collect();

        $violations = Schema::hasTable('traffic_violations')
            ? TrafficViolation::with('vehicle')->where('user_id', $citizen->id)->latest('id')->get()
            : collect();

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

        return response()->view('citizen.vehicles', compact(
            'citizen',
            'vehicles',
            'violations',
            'trafficDocuments',
            'trafficRequests',
            'assessments'
        ))->header('Cache-Control', 'no-store, private');
    }

    public function storeVehicle(Request $request): RedirectResponse
    {
        $citizen = $request->user();
        $data = $request->validate([
            'plate_number' => ['required', 'string', 'max:40'],
            'vehicle_type' => ['required', 'string', 'max:60'],
            'make_model' => ['required', 'string', 'max:120'],
            'year' => ['nullable', 'integer', 'min:1960', 'max:2035'],
            'color' => ['nullable', 'string', 'max:40'],
            'chassis_number' => ['nullable', 'string', 'max:80'],
            'registration_expiry' => ['nullable', 'date_format:Y-m-d'],
        ]);

        CitizenVehicle::create([
            'user_id' => $citizen->id,
            'plate_number' => $data['plate_number'],
            'vehicle_type' => $data['vehicle_type'],
            'make_model' => $data['make_model'],
            'year' => $data['year'] ?? null,
            'color' => $data['color'] ?? null,
            'chassis_number' => $data['chassis_number'] ?? null,
            'registration_expiry' => $data['registration_expiry'] ?? today()->addYear()->toDateString(),
            'status' => 'active',
        ]);

        return redirect()->route('citizen.vehicles')->with('status', 'تم تسجيل المركبة في حسابك بنجاح.');
    }

    public function payViolation(Request $request, int $id, CitizenUpdates $updates): RedirectResponse
    {
        $citizen = $request->user();
        $violation = DB::transaction(function () use ($citizen, $id) {
            $item = TrafficViolation::where('user_id', $citizen->id)->lockForUpdate()->findOrFail($id);
            if ($item->status !== 'paid') {
                $item->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                    'receipt_reference' => 'TRV-'.strtoupper(Str::random(8)),
                ]);
            }

            return $item;
        });

        $updates->notify(
            $citizen,
            'violation:paid:'.$violation->id,
            'violation_paid',
            'تم سداد المخالفة المرورية بنجاح',
            'تم سداد المخالفة رقم '.$violation->violation_number.' بمبلغ '.$violation->amount.' '.$violation->currency.' (مرجع الإيصال: '.$violation->receipt_reference.').',
        );

        return redirect()->route('citizen.vehicles')->with('status', 'تم سداد المخالفة بنجاح وإصدار مرجع الإيصال: '.$violation->receipt_reference);
    }

    public function updateContact(Request $request): RedirectResponse
    {
        $citizen = $request->user();
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($citizen->id)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9]{7,15}$/'],
            'national_address' => ['nullable', 'string', 'max:255'],
        ]);

        $citizen->forceFill([
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'national_address' => $data['national_address'] ?? null,
        ])->save();

        return redirect()->route('profile.edit')->with('status', 'تم تحديث بيانات التواصل والعنوان الوطني بنجاح.');
    }
}
