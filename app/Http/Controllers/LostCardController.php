<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveIdentityCardForm;
use App\Models\LostCardCase;
use App\Services\LostCardWorkflow;
use App\Services\Oversight\AuditTrail;
use App\Services\Registration\MockCivilSystems;
use App\Services\ServiceRequestSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class LostCardController extends Controller
{
    public function index(Request $request, LostCardWorkflow $workflow)
    {
        abort_unless($workflow::enabled(), 404);
        $user = $request->user();
        if ($user->role !== 'citizen') {
            if (in_array($user->role, ['admin', 'employee'], true) && $workflow->canOperate($user)) {
                return redirect()->route($user->role.'.lost-cards.index');
            }

            return $this->privateView('lost-cards.access', []);
        }
        $cases = LostCardCase::where('user_id', $user->id)->with(['police', 'notice', 'application', 'replacementForm'])->latest('id')->paginate(15);

        return $this->privateView('lost-cards.citizen', [
            'cases' => $cases,
            'cards' => $workflow->cards($user),
            'case' => null,
            'reportToken' => (string) Str::uuid(),
        ]);
    }

    public function report(Request $request, LostCardWorkflow $workflow)
    {
        abort_unless($workflow::enabled(), 404);
        $validated = $request->validate([
            'holder_name' => ['required', 'string', 'max:255', function ($attribute, $value, $fail) {
                if (! LostCardWorkflow::isQuadrupleName($value)) {
                    $fail('أدخل الاسم الرباعي كاملاً (أربعة مقاطع على الأقل).');
                }
            }],
            'national_id' => ['nullable', 'string', 'max:20', 'regex:/^[0-9٠-٩۰-۹\s]{5,20}$/u'],
            'loss_place' => ['required', 'string', 'max:150'],
            'lost_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'loss_circumstances' => ['nullable', 'string', 'max:1000'],
            'report_token' => ['nullable', 'uuid'],
            'card' => ['nullable', 'string', 'max:100'],
        ], [
            'holder_name.required' => 'أدخل الاسم الرباعي.',
            'national_id.regex' => 'أدخل الرقم الوطني بأرقام صحيحة (من 5 إلى 20 رقمًا) أو اتركه فارغًا.',
            'loss_place.required' => 'أدخل مكان فقدان البطاقة.',
            'lost_on.required' => 'أدخل تاريخ فقدان البطاقة.',
            'lost_on.date_format' => 'أدخل تاريخ فقدان صحيحًا.',
            'lost_on.before_or_equal' => 'لا يمكن أن يكون تاريخ الفقدان في المستقبل.',
        ]);

        $case = $workflow->report($request->user(), $validated);

        return redirect()->route('citizen.lost-cards.show', $case)
            ->with('lost_card_created', true)
            ->with('status', 'تم تسجيل بلاغ فقدان البطاقة الشخصية بنجاح.');
    }

    public function show(Request $request, LostCardCase $case)
    {
        $this->owner($request, $case);
        $case->load(['police', 'notice', 'application', 'replacementForm']);

        return $this->privateView('lost-cards.citizen', [
            'case' => $case,
            'showSuccessModal' => session('lost_card_created') || (! $case->citizen_confirmed_at && ! $case->application_id),
        ]);
    }

    public function confirm(Request $request, LostCardCase $case, LostCardWorkflow $workflow)
    {
        $this->owner($request, $case);
        $form = $workflow->confirmPublicationAndInvalidate($case, $request->user());

        return redirect()->route('citizen.lost-cards.form', ['case' => $case, 'step' => $form->current_step])
            ->with('status', 'تم تأكيد النشر في صحيفة الثورة وإلغاء النسخة المفقودة. أكمل الآن خطوات طلب بدل الفاقد.');
    }

    public function form(Request $request, LostCardCase $case, LostCardWorkflow $workflow)
    {
        $this->owner($request, $case);
        abort_unless($case->confirmedForReplacement(), 409, 'أكد بلاغ الفقدان والموافقة على النشر أولاً.');
        $form = $case->replacementForm ?: $workflow->confirmPublicationAndInvalidate($case, $request->user());
        $case->refresh()->load(['police', 'notice', 'application']);
        $form->load(['photo', 'application', 'service']);

        $request->validate(['step' => ['nullable', 'integer', 'between:1,4']]);
        $step = ($form->submitted_at && ! $form->correctionIsOpen())
            ? 4
            : min((int) $request->input('step', $form->current_step), max(1, $form->current_step));

        $reviewToken = null;
        if ($step === 4 && (! $form->submitted_at || $form->correctionIsOpen())) {
            $reviewToken = (string) Str::uuid();
            $reviews = array_filter($request->session()->get('lost_card_reviews', []), fn ($item) => $item['expires_at'] >= now()->timestamp);
            $reviews = array_slice($reviews, -9, null, true);
            $reviews[$reviewToken] = [
                'fingerprint' => $workflow->replacementFingerprint($request->user(), $case, $form),
                'expires_at' => now()->addMinutes(30)->timestamp,
            ];
            $request->session()->put('lost_card_reviews', $reviews);
        }

        $smsPreviewCode = null;
        if (session('lost_card_sms_code') && (MockCivilSystems::enabled() || app()->environment(['local', 'testing']))) {
            try {
                $smsPreviewCode = Crypt::decryptString((string) session('lost_card_sms_code'));
            } catch (\Throwable) {
                $smsPreviewCode = null;
            }
        }

        $civilPerson = $workflow->civilPersonFor($request->user());

        return $this->privateView('lost-cards.form', [
            'case' => $case,
            'form' => $form,
            'step' => $step,
            'service' => $workflow->service(),
            'reviewToken' => $reviewToken,
            'smsPreviewCode' => $smsPreviewCode,
            'civilPerson' => $civilPerson,
        ]);
    }

    public function sendOtp(Request $request, LostCardCase $case, LostCardWorkflow $workflow)
    {
        $this->owner($request, $case);
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255', function ($attribute, $value, $fail) {
                if (! LostCardWorkflow::isQuadrupleName($value)) {
                    $fail('أدخل الاسم الرباعي كاملاً (أربعة مقاطع على الأقل).');
                }
            }],
            'phone' => ['required', 'string', 'max:30'],
            'version' => ['nullable', 'integer', 'min:1'],
        ], [
            'full_name.required' => 'أدخل الاسم الرباعي.',
            'phone.required' => 'أدخل رقم الجوال.',
        ]);

        $code = $workflow->sendVerificationOtp($case, $request->user(), $data['full_name'], $data['phone'], isset($data['version']) ? (int) $data['version'] : null);

        return redirect()->route('citizen.lost-cards.form', ['case' => $case, 'step' => 1])
            ->with('lost_card_sms_code', Crypt::encryptString($code))
            ->with('status', 'تم إرسال رمز المصادقة عبر محاكاة رسالة الجوال (SMS).');
    }

    public function verifyOtp(Request $request, LostCardCase $case, LostCardWorkflow $workflow)
    {
        $this->owner($request, $case);
        $data = $request->validate([
            'otp' => ['required', 'string', 'regex:/^[0-9٠-٩۰-۹]{6}$/u'],
            'version' => ['nullable', 'integer', 'min:1'],
        ], [
            'otp.required' => 'أدخل رمز التحقق المرسل إلى جوالك.',
            'otp.regex' => 'يجب أن يتكون رمز التحقق من 6 أرقام.',
        ]);

        $workflow->verifyOtp($case, $request->user(), $data['otp'], isset($data['version']) ? (int) $data['version'] : null);

        return redirect()->route('citizen.lost-cards.form', ['case' => $case, 'step' => 2])
            ->with('status', 'تم التحقق من الجوال ومطابقة السجل المدني بنجاح.');
    }

    public function saveStep(Request $request, LostCardCase $case, LostCardWorkflow $workflow)
    {
        $this->owner($request, $case);
        $data = $request->validate([
            'step' => ['required', 'integer', 'between:1,3'],
            'action' => ['required', 'in:save,next'],
            'version' => ['required', 'integer', 'min:1'],
            'photo' => ['nullable', 'image', 'max:'.config('identity_card.photo.max_kb', 2048), 'dimensions:min_width='.config('identity_card.photo.min_width', 600).',min_height='.config('identity_card.photo.min_height', 600)],
        ], SaveIdentityCardForm::validationMessages());

        $form = $workflow->saveReplacementStep(
            $case,
            $request->user(),
            (int) $data['step'],
            $data['action'],
            (int) $data['version'],
            $request->file('photo')
        );

        $targetStep = $data['action'] === 'next' ? min(4, (int) $data['step'] + 1) : (int) $data['step'];

        return redirect()->route('citizen.lost-cards.form', ['case' => $case, 'step' => $targetStep])
            ->with('status', $data['action'] === 'next' ? 'تم حفظ المرحلة والانتقال للخطوة التالية.' : 'تم حفظ المسودة بنجاح.');
    }

    public function submit(Request $request, LostCardCase $case, LostCardWorkflow $workflow, ServiceRequestSubmission $submission)
    {
        $this->owner($request, $case);
        if ($case->replacement_form_id) {
            $data = $request->validate([
                'version' => ['required', 'integer', 'min:1'],
                'review_token' => ['required', 'uuid'],
                'declaration' => ['accepted'],
            ], SaveIdentityCardForm::validationMessages());

            try {
                $workflow->submitReplacement(
                    $case,
                    $request->user(),
                    (int) $data['version'],
                    $request->session()->get('lost_card_reviews.'.$data['review_token']),
                    $submission
                );
            } catch (HttpExceptionInterface $exception) {
                if (! in_array($exception->getStatusCode(), [409, 410], true)) {
                    throw $exception;
                }

                return redirect()->route('citizen.lost-cards.form', ['case' => $case, 'step' => 4])
                    ->withErrors(['submission' => 'تغيّرت حالة الطلب أو انتهت صلاحية المراجعة. حدّث الصفحة ثم أعد المحاولة.']);
            }
            $request->session()->forget('lost_card_reviews.'.$data['review_token']);

            return redirect()->route('citizen.lost-cards.form', ['case' => $case, 'step' => 4])
                ->with('status', 'تم إرسال طلب إصدار بطاقة شخصية بدل فاقد بنجاح.');
        }

        $data = $request->validate([
            'given_name' => ['required', 'string', 'max:100'],
            'father_name' => ['required', 'string', 'max:100'],
            'grandfather_name' => ['required', 'string', 'max:100'],
            'family_name' => ['required', 'string', 'max:100'],
            'issuing_governorate' => ['required', 'string', 'max:150'],
            'issuing_center' => ['required', 'string', 'max:150'],
            'previous_issued_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$case->lost_on],
            'signature' => ['required', 'string', 'max:200'],
            'declaration' => ['accepted'],
        ]);
        unset($data['declaration']);
        $application = $workflow->submit($case, $request->user(), $data, $submission);

        return redirect()->route('citizen.applications.success', $application->id);
    }

    public function staff(Request $request, LostCardWorkflow $workflow, ?LostCardCase $case = null)
    {
        abort_unless($workflow->canOperate($request->user()), 403);
        $queue = $case ? null : LostCardCase::with('police', 'notice', 'application')->latest('id')->paginate(20);
        $case?->load('police', 'notice', 'application');

        return $this->privateView('lost-cards.staff', ['lostCardCase' => $case, 'queue' => $queue]);
    }

    public function police(Request $request, LostCardCase $case, LostCardWorkflow $workflow)
    {
        $workflow->recordPolice($case, $request->user());

        return $this->returnToCase($request, $case, 'تم حفظ بلاغ الشرطة التجريبي.');
    }

    public function notice(Request $request, LostCardCase $case, LostCardWorkflow $workflow)
    {
        $workflow->requestNotice($case, $request->user());

        return $this->returnToCase($request, $case, 'تم حفظ طلب النشر التجريبي.');
    }

    public function publish(Request $request, LostCardCase $case, LostCardWorkflow $workflow)
    {
        $data = $request->validate([
            'published_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'issue_number' => ['required', 'string', 'max:50'],
            'page_number' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);
        $workflow->publish($case, $request->user(), $data);

        return $this->returnToCase($request, $case, 'تم توثيق النشر التجريبي وإشعار المواطن.');
    }

    public function verify(Request $request, LostCardCase $case, string $agency, LostCardWorkflow $workflow)
    {
        if ($request->user()->role === 'citizen') {
            $this->owner($request, $case);
        } else {
            abort_unless($workflow->canOperate($request->user()), 403);
        }
        $record = $agency === 'police' ? $case->police : $case->notice;
        abort_unless($record, 404);
        app(AuditTrail::class)->record('lost_card.'.$agency.'_verified', 'lost_card_case', $case->id, $request->user());

        return response()->json(['simulation' => true, 'agency' => $agency, 'case' => $case->reference,
            'record' => $record->only(['reference', 'status', 'published_on', 'issue_number', 'page_number']),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function returnToCase(Request $request, LostCardCase $case, string $message)
    {
        return redirect()->route($request->user()->role.'.lost-cards.show', ['case' => $case, 'tools' => 'lost-cards'])->with('status', $message);
    }

    private function owner(Request $request, LostCardCase $case): void
    {
        abort_unless(LostCardWorkflow::enabled() && $request->user()->id === $case->user_id, 404);
    }

    private function privateView(string $view, array $data)
    {
        return response()->view($view, $data)->header('Cache-Control', 'private, no-store');
    }
}
