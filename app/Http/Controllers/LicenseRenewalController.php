<?php

namespace App\Http\Controllers;

use App\Models\CitizenServiceRequest;
use App\Models\MockWalletAccount;
use App\Models\TrafficViolation;
use App\Services\Licensing\LicenseRenewalService;
use App\Services\Payment\MockWalletAccountService;
use App\Services\Registration\MockPortraits;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LicenseRenewalController extends Controller
{
    public function __construct(
        private LicenseRenewalService $renewal,
        private MockWalletAccountService $wallets
    ) {}

    public function index(Request $request): Response
    {
        $citizen = $request->user();
        $service = $this->renewal->service();
        $holder = $this->renewal->holderProfile($citizen);
        $licenses = $this->renewal->citizenLicenses($citizen);
        $violations = $this->renewal->violationsSummary($citizen);
        $medical = $this->renewal->medicalStatus($citizen);
        $durations = $this->renewal->durationOptions();
        $activeRequest = $this->renewal->activeRenewalRequest($citizen);

        $walletAccounts = [
            MockWalletAccount::TYPE_JAIB => $this->wallets->ensureForCitizen($citizen, MockWalletAccount::TYPE_JAIB),
            MockWalletAccount::TYPE_JAWALI => $this->wallets->ensureForCitizen($citizen, MockWalletAccount::TYPE_JAWALI),
        ];

        $recentRequests = $citizen->serviceRequests()
            ->where('service_code', LicenseRenewalService::SERVICE_CODE)
            ->with(['charge', 'issuedDocument'])
            ->latest('id')
            ->limit(10)
            ->get();

        // تحديد أعلى خطوة مفتوحة بناءً على الشروط الفعلية
        $hasRenewableLicense = $licenses->contains(fn ($l) => $l['is_renewable']);
        $chargePaid = $activeRequest?->charge?->status === 'paid';
        $confirmed = (bool) data_get($activeRequest?->request_data, 'confirmed_for_approval_at');

        $maxUnlockedStep = match (true) {
            ! $hasRenewableLicense => 1,
            $violations['has_unpaid'] => 2,
            ! $medical['verified'] => 3,
            ! $activeRequest => 4,
            ! $chargePaid => 5,
            ! $confirmed => 6,
            default => 7,
        };

        $savedProgress = $request->session()->get('license_renewal_progress.'.$citizen->id, []);
        $requestedStep = (int) $request->query('step', $savedProgress['step'] ?? $maxUnlockedStep);
        $currentStep = max(1, min($requestedStep, $maxUnlockedStep));

        // إذا تم فتح خطوة جديدة أعلى تلقائيًا (مثل بعد السداد أو بعد تجهيز الطلب)، نتقدم إليها
        if ($request->session()->pull('license_renewal_advance_to')) {
            $currentStep = $maxUnlockedStep;
        }

        $selectedLicenseId = (int) ($savedProgress['selected_license_id']
            ?? data_get($activeRequest?->request_data, 'previous_document_id')
            ?? $licenses->firstWhere('is_renewable', true)['id'] ?? 0);

        $selectedYears = (int) ($savedProgress['selected_years']
            ?? data_get($activeRequest?->request_data, 'renewal_years')
            ?? ($durations->first()?->years ?? 5));

        return response()
            ->view('citizen.license-renewal.index', compact(
                'citizen',
                'service',
                'holder',
                'licenses',
                'violations',
                'medical',
                'durations',
                'walletAccounts',
                'activeRequest',
                'recentRequests',
                'currentStep',
                'maxUnlockedStep',
                'selectedLicenseId',
                'selectedYears',
                'hasRenewableLicense',
                'chargePaid',
                'confirmed'
            ))
            ->header('Cache-Control', 'no-store, private');
    }

    public function saveProgress(Request $request): JsonResponse
    {
        $citizen = $request->user();
        $validated = $request->validate([
            'step' => ['required', 'integer', 'min:1', 'max:7'],
            'selected_license_id' => ['nullable', 'integer'],
            'selected_years' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $key = 'license_renewal_progress.'.$citizen->id;
        $existing = $request->session()->get($key, []);
        $updated = array_merge($existing, array_filter($validated, fn ($v) => $v !== null));
        $request->session()->put($key, $updated);

        return response()->json(['ok' => true, 'progress' => $updated]);
    }

    public function portrait(Request $request, MockPortraits $portraits): BinaryFileResponse
    {
        $holder = $this->renewal->holderProfile($request->user());
        $image = $holder['person'] ? $portraits->viewableImage($holder['person']) : null;
        abort_unless($image !== null, 404);

        return response()->file($image['path'], [
            'Content-Type' => $image['mime'],
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function requestViolationOtp(Request $request, TrafficViolation $violation): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'wallet_type' => ['required', 'string', 'in:jaib,jawali'],
        ]);

        $otpData = $this->renewal->requestViolationOtp($request->user(), $violation, $validated['wallet_type']);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true] + $otpData);
        }

        return redirect()
            ->route('citizen.license-renewal.index', ['step' => 2])
            ->with('status', "تم إرسال رمز التحقق التجريبي (OTP) لسداد المخالفة {$violation->violation_number}: {$otpData['otp_code']} (صالح لمدة 10 دقائق).")
            ->with('violation_otp_id', $violation->id)
            ->with('violation_otp_code', $otpData['otp_code']);
    }

    public function confirmViolationPayment(Request $request, TrafficViolation $violation): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'otp_code' => ['required', 'string', 'max:16'],
        ]);

        $paid = $this->renewal->confirmViolationPayment($request->user(), $violation, $validated['otp_code']);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "تم سداد المخالفة {$paid->violation_number} بنجاح (مرجع الإيصال: {$paid->receipt_reference}).",
                'violation' => $paid,
            ]);
        }

        return redirect()
            ->route('citizen.license-renewal.index', ['step' => 2])
            ->with('status', "تم سداد المخالفة رقم {$paid->violation_number} بنجاح وإصدار إيصال السداد ({$paid->receipt_reference}).");
    }

    public function violationReceipt(Request $request, TrafficViolation $violation)
    {
        abort_unless($request->user()->is_active && ($request->user()->id === $violation->user_id || $request->user()->role === 'admin'), 403);
        abort_unless($violation->status === 'paid' && filled($violation->receipt_reference), 404);

        $verifyUrl = route('public.verify', ['code' => $violation->receipt_reference]);
        $qrCode = Builder::create()
            ->writer(new SvgWriter)
            ->data($verifyUrl)
            ->size(120)
            ->margin(2)
            ->build()
            ->getDataUri();

        $pdf = app('dompdf.wrapper')
            ->loadView('payments.violation-receipt-pdf', [
                'violation' => $violation->load('citizen'),
                'qrCode' => $qrCode,
                'verifyUrl' => $verifyUrl,
            ])
            ->setPaper('a4', 'portrait')
            ->setOptions(['isRemoteEnabled' => false]);

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="violation-receipt-'.$violation->violation_number.'.pdf"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function verifyMedical(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'medical_code' => ['required', 'string', 'max:32'],
        ]);

        $exam = $this->renewal->verifyMedicalCode($request->user(), $validated['medical_code']);

        return back()->with('status', 'تم التحقق الإلكتروني من الفحص الطبي المعتمد بتاريخ '.$exam->examined_at?->format('Y-m-d').' بنجاح.');
    }

    public function prepare(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'previous_document_id' => ['required', 'integer'],
            'renewal_years' => ['required', 'integer', 'min:1', 'max:20'],
            'fee' => ['prohibited'],
            'amount' => ['prohibited'],
        ], [
            'fee.prohibited' => 'تُحتسب رسوم التجديد تلقائيًا من قاعدة البيانات ولا يُسمح بتعديلها.',
            'amount.prohibited' => 'تُحتسب رسوم التجديد تلقائيًا من قاعدة البيانات ولا يُسمح بتعديلها.',
        ]);

        $application = $this->renewal->createOrPrepareRenewal(
            $request->user(),
            (int) $validated['previous_document_id'],
            (int) $validated['renewal_years']
        );

        $request->session()->put('license_renewal_progress.'.$request->user()->id, [
            'step' => 5,
            'selected_license_id' => (int) $validated['previous_document_id'],
            'selected_years' => (int) $validated['renewal_years'],
        ]);
        $request->session()->put('license_renewal_advance_to', 5);

        return redirect()
            ->route('citizen.license-renewal.index', ['step' => 5])
            ->with('status', "تم تجهيز طلب تجديد الرخصة رقم {$application->reference} واحتساب الرسوم ({$application->service_fee} {$application->service_currency}). أتمّ السداد عبر جيب أو جوالي للمتابعة.");
    }

    public function confirm(Request $request, CitizenServiceRequest $application): RedirectResponse
    {
        $confirmed = $this->renewal->confirmAndSendForApproval($request->user(), $application);

        $request->session()->put('license_renewal_progress.'.$request->user()->id, ['step' => 7]);
        $request->session()->put('license_renewal_advance_to', 7);

        return redirect()
            ->route('citizen.license-renewal.index', ['step' => 7])
            ->with('status', "تم تأكيد طلب التجديد رقم {$confirmed->reference} وإرساله للاعتماد وإصدار الرخصة المجددة.");
    }
}
