<?php

namespace App\Http\Controllers;

use App\Models\CitizenAppointment;
use App\Models\CitizenDependent;
use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\CitizenVehicle;
use App\Models\GovernmentService;
use App\Models\RequestCharge;
use App\Models\TrafficViolation;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class InquiryHubController extends Controller
{
    public const SECTORS = [
        'all' => 'جميع الطلبات والمعاملات',
        'identity' => 'الهوية الوطنية والأحوال المدنية',
        'passports' => 'الجوازات',
        'residency' => 'الإقامة وشؤون المقيمين',
        'traffic' => 'المرور والمركبات',
        'public_security' => 'الأمن العام',
        'appointments' => 'المواعيد',
        'documents' => 'الوثائق الرقمية',
        'dependents' => 'التابعين',
        'payments' => 'المدفوعات والفواتير',
    ];

    public function index(Request $request, ?string $sector = null): Response
    {
        $activeSector = $sector ?? (string) $request->query('sector', 'all');
        if (! array_key_exists($activeSector, self::SECTORS)) {
            $activeSector = 'all';
        }

        $filters = $request->validate([
            'reference' => ['nullable', 'string', 'max:100'],
            'request_id' => ['nullable', 'integer', 'min:1'],
            'national_id' => ['nullable', 'string', 'max:50'],
            'service_code' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:50'],
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $user = $request->user();
        $isStaff = $user && in_array($user->role, ['admin', 'employee'], true);
        $servicesList = GovernmentService::where('is_active', true)->orderBy('id')->get(['code', 'name', 'document_type']);

        $sectorCodes = match ($activeSector) {
            'identity' => ['identity-first-issue', 'identity-renewal', 'identity-lost', 'identity-damaged', 'birth-certificate-first-issue', 'death-certificate-first-issue', 'family-record-issuance', 'civil-record-correction'],
            'passports' => ['passport-first-issue', 'passport-renewal', 'passport-lost-replacement'],
            'residency' => ['residency-first-issue', 'residency-renewal'],
            'traffic' => ['license-first-issue', 'license-renewal', 'license-lost-replacement', 'vehicle-registration-renewal', 'vehicle-ownership-transfer', 'traffic-violations-inquiry'],
            'public_security' => ['criminal-clearance-first-issue', 'firearm-license-first-issue', 'airgun-license-loss-damage', 'security-statement-request'],
            default => null,
        };

        $requestsQuery = CitizenServiceRequest::with(['service', 'citizen', 'charge', 'attachments', 'issuedDocument.delivery'])->latest('id');
        if (! $user) {
            $requestsQuery->whereRaw('1 = 0');
        } elseif (! $isStaff) {
            $requestsQuery->where('user_id', $user->id);
        }

        if ($sectorCodes !== null) {
            $requestsQuery->whereIn('service_code', $sectorCodes);
        }
        if (filled($filters['reference'] ?? null)) {
            $requestsQuery->where('reference', 'like', '%'.trim($filters['reference']).'%');
        }
        if (filled($filters['request_id'] ?? null)) {
            $requestsQuery->whereKey((int) $filters['request_id']);
        }
        if ($isStaff && filled($filters['national_id'] ?? null)) {
            $nid = trim($filters['national_id']);
            $requestsQuery->whereHas('citizen', fn ($q) => $q->where('national_id', $nid));
        }
        if (filled($filters['service_code'] ?? null)) {
            $requestsQuery->where('service_code', $filters['service_code']);
        }
        if (filled($filters['status'] ?? null)) {
            $requestsQuery->where('status', $filters['status']);
        }
        if (filled($filters['from_date'] ?? null)) {
            $requestsQuery->whereDate('created_at', '>=', $filters['from_date']);
        }
        if (filled($filters['to_date'] ?? null)) {
            $requestsQuery->whereDate('created_at', '<=', $filters['to_date']);
        }

        $requests = $requestsQuery->paginate(12)->withQueryString();

        $extra = [
            'appointments' => $user ? CitizenAppointment::with('slot', 'application')
                ->when(! $isStaff, fn ($q) => $q->where('user_id', $user->id))
                ->latest('id')->take(15)->get() : collect(),
            'documents' => $user ? CitizenDocument::when(! $isStaff, fn ($q) => $q->where('user_id', $user->id))
                ->latest('id')->take(15)->get() : collect(),
            'dependents' => ($user && Schema::hasTable('citizen_dependents'))
                ? CitizenDependent::when(! $isStaff, fn ($q) => $q->where('user_id', $user->id))->latest('id')->take(15)->get()
                : collect(),
            'vehicles' => ($user && Schema::hasTable('citizen_vehicles'))
                ? CitizenVehicle::when(! $isStaff, fn ($q) => $q->where('user_id', $user->id))->latest('id')->take(15)->get()
                : collect(),
            'violations' => ($user && Schema::hasTable('traffic_violations'))
                ? TrafficViolation::when(! $isStaff, fn ($q) => $q->where('user_id', $user->id))->latest('id')->take(15)->get()
                : collect(),
            'charges' => $user ? RequestCharge::with(['application', 'payment'])
                ->when(! $isStaff, fn ($q) => $q->where('user_id', $user->id))
                ->latest('id')->take(15)->get() : collect(),
        ];

        $sectors = self::SECTORS;

        return response()->view('public.inquiries', compact(
            'activeSector',
            'sectors',
            'filters',
            'servicesList',
            'requests',
            'extra',
            'isStaff'
        ))->header('Cache-Control', 'no-store, private');
    }
}
