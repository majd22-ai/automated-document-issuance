<?php

namespace App\Http\Controllers;

use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\LostCardCase;
use App\Services\Attachments\ManageAttachments;
use App\Services\LostCardWorkflow;
use App\Services\Oversight\AuditTrail;
use App\Services\PhotoQuality;
use App\Services\Simulation\LostCardSimulationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LostCardReplacementJourneyController extends Controller
{
    private const SESSION_KEY = 'lost_card_sim_journey';

    public function __construct(
        private readonly LostCardSimulationService $simulationService,
    ) {}

    /**
     * Step 1: Verify citizen name (Civil Registry) + Police Report + Al-Thawra Publication,
     * then generate simulated OTP shown in popup modal "محاكاة لرقم الجوال المدخل".
     */
    public function verifyDocuments(Request $request)
    {
        abort_unless(LostCardSimulationService::enabled(), 404);
        $citizen = $request->user();
        abort_unless($citizen && $citizen->role === 'citizen', 403);

        $validated = $request->validate([
            'citizen_name' => ['required', 'string', 'max:150', function ($attribute, $value, $fail) {
                if (! LostCardWorkflow::isQuadrupleName($value)) {
                    $fail('أدخل الاسم الرباعي كاملاً كما هو مسجل في البطاقة.');
                }
            }],
            'phone_number' => ['required', 'string', 'max:30'],
            'police_report_number' => ['required', 'string', 'max:40'],
            'publication_register_number' => ['required', 'string', 'max:40'],
        ], [
            'citizen_name.required' => 'الاسم الرباعي كما هو مسجل في البطاقة مطلوب.',
            'phone_number.required' => 'رقم الجوال مطلوب.',
            'police_report_number.required' => 'رقم بلاغ فقدان البطاقة مطلوب.',
            'publication_register_number.required' => 'رقم منشور/قيد فقدان البطاقة مطلوب.',
        ]);

        // 1. Verify simulated police report + Al-Thawra publication strictly on server
        $verified = $this->simulationService->verifyDocumentsForReplacement(
            $citizen,
            $validated['police_report_number'],
            $validated['publication_register_number']
        );

        // 2. Verify citizen quadruple name in Civil Registry (mock_civil_persons or citizen record)
        $civilRecord = $this->matchCivilRecord($citizen, $validated['citizen_name']);
        if (! $civilRecord) {
            throw ValidationException::withMessages([
                'citizen_name' => 'لم يتم مطابقة الاسم الرباعي المدخل مع السجل المدني.',
            ]);
        }

        // 3. Generate simulated 6-digit OTP and store hash + verified state in server session
        $otp = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $request->session()->put(self::SESSION_KEY, [
            'citizen_id' => $citizen->id,
            'police_report_id' => $verified['report']->id,
            'police_report_number' => $verified['report']->report_number,
            'publication_request_id' => $verified['publication']->id,
            'publication_register_number' => $verified['publication']->publication_register_number,
            'phone_number' => trim($validated['phone_number']),
            'civil_data' => $civilRecord,
            'otp_hash' => Hash::make($otp),
            'otp_expires_at' => now()->addMinutes(10)->timestamp,
            'otp_verified' => false,
        ]);

        return redirect()
            ->route('citizen.lost-cards.index')
            ->with('sim_otp_preview', $otp)
            ->with('sim_otp_phone', trim($validated['phone_number']))
            ->with('status', 'تم التحقق من مستندات المحاكاة بنجاح. تم إرسال رمز التحقق التجريبي إلى نافذة محاكاة الجوال.');
    }

    /**
     * Step 2: Verify the simulated OTP code.
     */
    public function verifyOtp(Request $request)
    {
        abort_unless(LostCardSimulationService::enabled(), 404);
        $citizen = $request->user();
        abort_unless($citizen && $citizen->role === 'citizen', 403);

        $state = $request->session()->get(self::SESSION_KEY);
        if (! is_array($state) || (int) ($state['citizen_id'] ?? 0) !== (int) $citizen->id) {
            return redirect()->route('citizen.lost-cards.index')
                ->withErrors(['otp_code' => 'يرجى التحقق من مستندات الفقدان والنشر أولاً.']);
        }

        $validated = $request->validate([
            'otp_code' => ['required', 'digits:6'],
        ], [
            'otp_code.required' => 'يرجى إدخال رمز التحقق المكون من 6 أرقام.',
            'otp_code.digits' => 'رمز التحقق يجب أن يتكون من 6 أرقام.',
        ]);

        if (now()->timestamp > (int) ($state['otp_expires_at'] ?? 0)) {
            return redirect()->route('citizen.lost-cards.index')
                ->withErrors(['otp_code' => 'انتهت صلاحية رمز التحقق. يرجى إعادة التحقق من المستندات.']);
        }

        if (! Hash::check($validated['otp_code'], (string) ($state['otp_hash'] ?? ''))) {
            return redirect()->route('citizen.lost-cards.index')
                ->withErrors(['otp_code' => 'رمز التحقق غير صحيح.']);
        }

        $state['otp_verified'] = true;
        $request->session()->put(self::SESSION_KEY, $state);

        return redirect()
            ->route('citizen.lost-cards.index')
            ->with('status', 'تم التحقق من مستندات المحاكاة ورمز الجوال بنجاح. يمكنك الآن مراجعة بياناتك ورفع الصورة الشخصية وإرسال الطلب.');
    }

    /**
     * Step 3: Validate uploaded photo with PhotoQuality + create linked LostCardCase & CitizenServiceRequest
     * for employee review, approval, issuance (electronic copy PDF+QR), and delivery appointment.
     */
    public function submitReplacement(Request $request, ManageAttachments $attachments)
    {
        abort_unless(LostCardSimulationService::enabled(), 404);
        $citizen = $request->user();
        abort_unless($citizen && $citizen->role === 'citizen', 403);

        $state = $request->session()->get(self::SESSION_KEY);
        if (! is_array($state)
            || (int) ($state['citizen_id'] ?? 0) !== (int) $citizen->id
            || empty($state['otp_verified'])) {
            abort(403, 'لا يمكن تجاوز خطوة التحقق من المستندات ورمز التحقق.');
        }

        // Re-verify documents on server before creating the application
        $verified = $this->simulationService->verifyDocumentsForReplacement(
            $citizen,
            (string) $state['police_report_number'],
            (string) $state['publication_register_number']
        );

        $request->validate([
            'photo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'confirm_submission' => ['accepted'],
        ], [
            'photo.required' => 'يرجى رفع الصورة الشخصية المطابقة لشروط المنصة.',
            'photo.image' => 'الملف المرفوع يجب أن يكون صورة صحيحة.',
            'confirm_submission.accepted' => 'يرجى تأكيد الموافقة على إرسال الطلب.',
        ]);

        // Run platform PhotoQuality inspection
        $uploadedPhoto = $request->file('photo');
        app(PhotoQuality::class)->inspect($uploadedPhoto->getRealPath(), 'photo');

        $service = GovernmentService::where('code', LostCardWorkflow::SERVICE)->firstOrFail();

        $application = DB::transaction(function () use ($citizen, $service, $state, $verified): CitizenServiceRequest {
            $civil = $state['civil_data'];
            $reference = 'REQ-'.strtoupper(Str::ulid()->toBase32());

            $application = new CitizenServiceRequest;
            $application->forceFill([
                'reference' => $reference,
                'user_id' => $citizen->id,
                'government_service_id' => $service->id,
                'service_code' => $service->code,
                'service_name' => $service->name,
                'status' => 'submitted',
                'submitted_at' => now(),
                'request_data' => [
                    'source' => 'simulated_lost_card_journey',
                    'loss_reference' => $verified['report']->report_number,
                    'applicant_name' => $civil['name'],
                    'national_id' => $civil['national_id'],
                    'phone_number' => $state['phone_number'],
                    'police_report_number' => $verified['report']->report_number,
                    'publication_register_number' => $verified['publication']->publication_register_number,
                    'card_issue_governorate' => $verified['publication']->card_issue_governorate,
                    'lost_on' => $verified['report']->loss_date?->format('Y-m-d'),
                    'loss_location' => $verified['report']->loss_location,
                ],
            ])->save();

            $case = new LostCardCase;
            $case->forceFill([
                'reference' => 'LC-'.strtoupper(Str::random(10)),
                'user_id' => $citizen->id,
                'submission_token' => (string) Str::uuid(),
                'simulated_police_report_id' => $verified['report']->id,
                'simulated_publication_request_id' => $verified['publication']->id,
                'application_id' => $application->id,
                'holder_name' => $civil['name'],
                'national_id' => $civil['national_id'] ?: ($citizen->national_id ?: '0000000000'),
                'card_number' => $verified['publication']->lost_card_number ?: ($civil['national_id'] ?: 'SIM-CARD-'.substr($verified['report']->report_number, -6)),
                'loss_place' => $verified['report']->loss_location,
                'lost_on' => $verified['report']->loss_date?->format('Y-m-d') ?: now()->toDateString(),
                'loss_circumstances' => $verified['report']->circumstancesLabel(),
                'citizen_confirmed_at' => now(),
            ])->save();

            app(AuditTrail::class)->record(
                'lost_card.simulation_replacement_submitted',
                'citizen_service_request',
                $application->id,
                $citizen,
                'success',
                ['status' => 'submitted', 'action' => 'simulation_replacement']
            );

            return $application;
        });

        // Store the verified citizen photo attachment linked to the new application
        try {
            $attachments->upload($citizen, $service, $uploadedPhoto, 'personal_photo', $application);
        } catch (\Throwable) {
            // Fallback safe storage if service rule uses a different photo code
            $path = $uploadedPhoto->store('citizen-files', 'attachments');
            $reqData = is_array($application->request_data) ? $application->request_data : [];
            $reqData['uploaded_photo_path'] = $path;
            $application->forceFill(['request_data' => $reqData])->save();
        }

        $request->session()->forget(self::SESSION_KEY);

        return redirect()
            ->route('citizen.applications.show', $application->id)
            ->with('status', 'تم إرسال طلب إصدار بطاقة بدل فاقد أو تالف بنجاح وأُحيل إلى الموظف المختص للتحقق من البيانات والصورة وإكمال الإصدار وتحديد موعد التسليم.');
    }

    public function resetJourney(Request $request)
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('citizen.lost-cards.index');
    }

    /**
     * Match quadruple name against mock_civil_persons (preferred) or the citizen's verified profile.
     *
     * @return array{name: string, national_id: string, birth_date: string, birth_place: string, nationality: string}|null
     */
    private function matchCivilRecord($citizen, string $enteredName): ?array
    {
        $normalizedInput = $this->normalizeArabic($enteredName);

        if (Schema::hasTable('mock_civil_persons')) {
            $person = null;
            if ($citizen->mock_person_id) {
                $candidate = DB::table('mock_civil_persons')->where('id', $citizen->mock_person_id)->first();
                if ($candidate && $this->normalizeArabic((string) $candidate->name) === $normalizedInput) {
                    $person = $candidate;
                }
            }
            if (! $person) {
                $candidate = DB::table('mock_civil_persons')
                    ->where('normalized_name', $normalizedInput)
                    ->first();
                if ($candidate) {
                    $person = $candidate;
                }
            }
            if ($person) {
                return [
                    'name' => (string) $person->name,
                    'national_id' => (string) ($person->national_id ?? $citizen->nationalIdentity() ?? 'غير مسجل'),
                    'birth_date' => (string) ($person->birth_date ?? 'غير مسجل'),
                    'birth_place' => (string) ($person->birth_place ?? 'غير مسجل'),
                    'nationality' => 'يمني',
                ];
            }
        }

        if ($this->normalizeArabic((string) $citizen->name) === $normalizedInput) {
            return [
                'name' => (string) $citizen->name,
                'national_id' => (string) ($citizen->nationalIdentity() ?? 'غير مسجل'),
                'birth_date' => 'غير مسجل',
                'birth_place' => (string) ($citizen->national_address ?? 'غير مسجل'),
                'nationality' => (string) ($citizen->nationality ?? 'يمني'),
            ];
        }

        return null;
    }

    private function normalizeArabic(string $value): string
    {
        $value = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $value) ?? $value;
        $value = str_replace(['أ', 'إ', 'آ', 'ٱ', 'ى', 'ة'], ['ا', 'ا', 'ا', 'ا', 'ي', 'ه'], $value);
        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value);

        return mb_strtolower($value, 'UTF-8');
    }
}
