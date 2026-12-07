<?php

namespace App\Http\Controllers;

use App\Services\Attachments\ValidateAttachmentFile;
use App\Services\Registration\LinkedRegistration;
use App\Services\Registration\MockCivilSystems;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class LinkedRegistrationController extends Controller
{
    public function show(Request $r, int $step = 1)
    {
        abort_unless(MockCivilSystems::enabled(), 404);
        $pending = app(LinkedRegistration::class)->pending($r);
        $payload = $pending ? json_decode(Crypt::decryptString($pending->payload), true) : [];
        if ($step > 1 && (! $pending || ($payload['workflow'] ?? null) !== 'linked_mock')) {
            return redirect()->route('register');
        }
        if ($step === 3 && empty($payload['verified'])) {
            return redirect()->route('register.verify');
        }

        return response()->view('auth.linked-register', compact('step', 'payload'))->header('Cache-Control', 'no-store, private');
    }

    public function start(Request $r)
    {
        abort_unless(MockCivilSystems::enabled(), 404);
        if ($r->input('identity_path') === 'no_identity' && $r->hasAny(['birth_day', 'birth_month', 'birth_year'])) {
            $parts = $r->validate([
                'birth_day' => 'required|integer|between:1,31',
                'birth_month' => 'required|integer|between:1,12',
                'birth_year' => 'required|integer|between:1900,'.date('Y'),
            ], ['*.required' => '???? ????? ?????? ??????.', '*.integer' => '???? ??????? ??????.', '*.between' => '???? ???? ????? ???????.']);
            if (! checkdate((int) $parts['birth_month'], (int) $parts['birth_day'], (int) $parts['birth_year'])) {
                throw \Illuminate\Validation\ValidationException::withMessages(['birth_date' => '????? ??????? ??? ????. ???? ?? ????? ?????? ??????.']);
            }
            $r->merge(['birth_date' => sprintf('%04d-%02d-%02d', $parts['birth_year'], $parts['birth_month'], $parts['birth_day'])]);
        }
        $data = $r->validate([
            'identity_path' => 'required|in:has_identity,no_identity',
            'name' => ['required', 'string', 'max:100', 'regex:/^\s*[\p{Arabic}\p{L}]+(?:\s+[\p{Arabic}\p{L}]+){3,}\s*$/u'],
            'national_id' => 'nullable|required_if:identity_path,has_identity|prohibited_if:identity_path,no_identity|regex:/^[0-9]{5,20}$/D|unique:users,national_id',
            'email' => 'required|email|max:255|unique:users,email', 'phone' => ['required', 'regex:/^7[0-9]{8}$/D'],
            'birth_date' => 'nullable|required_if:identity_path,no_identity|date|before_or_equal:today',
            'birth_place' => 'nullable|required_if:identity_path,no_identity|string|max:150',
            'father_name' => ['nullable', 'required_if:identity_path,no_identity', 'string', 'max:100', 'regex:/^\s*[\p{Arabic}\p{L}]+(?:\s+[\p{Arabic}\p{L}]+){3,}\s*$/u'],
            'mother_name' => ['nullable', 'required_if:identity_path,no_identity', 'string', 'max:100', 'regex:/^\s*[\p{Arabic}\p{L}]+(?:\s+[\p{Arabic}\p{L}]+){3,}\s*$/u'],
            'father_national_id' => 'nullable|required_if:identity_path,no_identity|regex:/^[0-9]{5,20}$/D',
            'mother_national_id' => 'nullable|required_if:identity_path,no_identity|regex:/^[0-9]{5,20}$/D',
            'family_reference' => 'nullable|string|max:100', 'additional_information' => 'nullable|string|max:1000',
            'birth_certificate' => 'nullable|image|mimes:jpg,jpeg,png|max:2048', 'terms' => 'accepted',
            'role' => 'missing', 'is_active' => 'missing', 'registration_status' => 'missing', 'mock_person_id' => 'missing', 'digital_account_id' => 'missing',
        ], [
            '*.required' => 'هذا الحقل مطلوب.',
            '*.required_if' => 'هذا الحقل مطلوب لمسار التسجيل المختار.',
            '*.unique' => 'هذه البيانات مسجّلة مسبقاً ولديها حساب بالفعل.',
            'national_id.unique' => 'هذا الرقم الوطني مسجّل مسبقاً ولديه حساب بالفعل. يمكنك تسجيل الدخول أو استعادة كلمة المرور.',
            'email.unique' => 'هذا البريد الإلكتروني مسجّل مسبقاً في حساب آخر. استخدم بريدًا آخر أو سجّل الدخول.',
            '*.email' => 'أدخل بريدًا إلكترونيًا صحيحًا.',
            '*.regex' => 'تنسيق البيانات غير صحيح.',
            'name.regex' => 'يجب إدخال الاسم الرباعي كاملًا (أربعة مقاطع على الأقل).',
            'father_name.regex' => 'يجب إدخال الاسم الرباعي للأب كاملًا (أربعة مقاطع على الأقل).',
            'mother_name.regex' => 'يجب إدخال الاسم الرباعي للأم كاملًا (أربعة مقاطع على الأقل).',
            'father_national_id.required_if' => 'الرقم الوطني للأب مطلوب لمسار التسجيل بدون بطاقة.',
            'mother_national_id.required_if' => 'الرقم الوطني للأم مطلوب لمسار التسجيل بدون بطاقة.',
            'father_national_id.regex' => 'أدخل الرقم الوطني للأب من 5 إلى 20 رقمًا.',
            'mother_national_id.regex' => 'أدخل الرقم الوطني للأم من 5 إلى 20 رقمًا.',
            '*.missing' => 'لا يمكن تعيين الصلاحيات أو نتائج التحقق من النموذج.',
            'terms.accepted' => 'وافق على الشروط لإكمال التسجيل.',
        ]);
        $path = null;
        try {
            if ($r->hasFile('birth_certificate')) {
                try {
                    app(ValidateAttachmentFile::class)->inspect($r->file('birth_certificate'), [
                        'max_kb' => 2048,
                        'allowed_mime_types' => ['image/jpeg', 'image/png'],
                    ]);
                } catch (ValidationException $error) {
                    throw ValidationException::withMessages(['birth_certificate' => $error->errors()['file'] ?? ['تعذر التحقق من الصورة.']]);
                }
                $path = $r->file('birth_certificate')->store('mock-registration-evidence', 'attachments');
            }
            unset($data['birth_certificate']);
            if ($path) {
                $data['birth_certificate_path'] = $path;
            }
            app(LinkedRegistration::class)->start($r, $data);
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('attachments')->delete($path);
            }
            throw $e;
        }

        return redirect()->route('register.verify');
    }

    public function verify(Request $r)
    {
        abort_unless(MockCivilSystems::enabled(), 404);
        $data = $r->validate(['code' => ['required', 'regex:/^[0-9]{6}$/D']], ['code.required' => 'أدخل الرمز.', 'code.regex' => 'أدخل ستة أرقام.']);
        app(LinkedRegistration::class)->verify($r, $data['code']);

        return redirect()->route('register.password');
    }

    public function password(Request $r)
    {
        abort_unless(MockCivilSystems::enabled(), 404);
        if ($r->isMethod('get')) {
            return $this->show($r, 3);
        }
        if ($pending = app(LinkedRegistration::class)->pending($r)) {
            $payload = json_decode(Crypt::decryptString($pending->payload), true);
            abort_if(($payload['workflow'] ?? null) !== 'linked_mock' || empty($payload['verified']), 403);
        }
        $data = $r->validate([
            'password' => ['required', 'string', 'max:255', 'confirmed', Password::min(8)->letters()->numbers()->symbols()],
            'username' => ['required', 'string', 'min:4', 'max:20', 'regex:/^[A-Za-z][A-Za-z0-9_]{3,19}$/D', 'unique:users,username', 'unique:users,national_id'],
        ], [
            'password.confirmed' => 'كلمتا المرور غير متطابقتين.',
            'password.min' => 'كلمة المرور لا تقل عن 8 أحرف.',
            'username.required' => 'أدخل اسم المستخدم.',
            'username.regex' => 'ابدأ بحرف إنجليزي واستخدم الحروف الإنجليزية والأرقام والشرطة السفلية فقط.',
            'username.min' => 'اسم المستخدم لا يقل عن 4 خانات.',
            'username.max' => 'اسم المستخدم لا يتجاوز 20 خانة.',
            'username.unique' => 'اسم المستخدم مستخدم بالفعل؛ اختر اسمًا آخر.',
        ]);
        $user = app(LinkedRegistration::class)->finish($r, $data);

        return redirect()->route('login')->with('status', 'تم إنشاء حسابك بنجاح. يرجى استكمال إجراءات تفعيل الحساب للتحقق من هويتك والاستفادة من الخدمات الإلكترونية.')->with('mock_account_id', $user->digital_account_id)->with('generated_username', $user->identity_path === 'no_identity' ? $user->username : null);
    }
}
