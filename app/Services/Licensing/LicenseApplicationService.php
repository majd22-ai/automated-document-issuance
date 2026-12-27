<?php

namespace App\Services\Licensing;

use App\Models\DrivingLicense;
use App\Models\LicenseApplication;
use App\Models\MedicalExam;
use App\Models\PracticalExam;
use App\Models\TheoryExam;
use App\Models\User;
use App\Models\VerificationCode;
use App\Services\Notifications\CitizenUpdates;
use App\Services\Oversight\AuditTrail;
use App\Services\Pdf\PdfGenerator;
use App\Services\Pdf\VerificationService;
use App\Models\CitizenDocument;
use App\Models\GovernmentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class LicenseApplicationService
{
    public const EXTRA_FIELDS = [
        'name_en' => 'الاسم الكامل بالإنجليزية', 'religion' => 'الديانة', 'marital_status' => 'الحالة الاجتماعية', 'profession' => 'المهنة',
        'education_level' => 'المستوى التعليمي', 'blood_type' => 'فصيلة الدم', 'city' => 'المدينة', 'street' => 'الشارع / الحي',
        'alternate_phone' => 'هاتف بديل',
    ];

    public const REQUIRED_EXTRA = ['name_en', 'religion', 'marital_status', 'profession', 'education_level', 'blood_type', 'city'];

    public function __construct(private CivilLookup $civil, private AuditTrail $audit, private CitizenUpdates $updates) {}

    /** Stage 1: verify ownership of the national number and create (or resume) the citizen's open application. */
    public function start(User $citizen, string $nationalId): LicenseApplication
    {
        $person = $this->civil->personOrFail($nationalId);
        if (! $this->civil->owns($citizen, $person)) {
            $this->audit->record('license_application.ownership_denied', 'civil_person', $person->id, $citizen, 'denied', ['action' => 'not_owner']);
            throw ValidationException::withMessages(['national_id' => 'الرقم الوطني لا يخص حسابك. يمكنك طلب الخدمة لنفسك فقط.']);
        }

        return DB::transaction(function () use ($citizen, $person) {
            User::whereKey($citizen->id)->lockForUpdate()->first();
            $app = LicenseApplication::where('user_id', $citizen->id)->whereIn('status', ['draft', 'returned'])->latest('id')->first();
            if ($app && $app->national_id !== $person->national_id) {
                throw ValidationException::withMessages(['national_id' => 'لديك طلب مفتوح برقم وطني آخر.']);
            }
            if (! $app) {
                $app = new LicenseApplication;
                $app->forceFill(['reference' => $this->reference(), 'user_id' => $citizen->id, 'person_id' => $person->id, 'national_id' => $person->national_id, 'status' => 'draft']);
            }
            $app->personal_data = $this->civil->profile($person, $citizen);
            $app->save();
            $this->audit->record('license_application.started', 'license_application', $app->id, $citizen, 'success', ['action' => 'started', 'status' => $app->status]);

            return $app;
        });
    }

    private function reference(): string
    {
        do {
            $ref = 'DL-'.now()->format('Y').'-'.strtoupper(Str::random(6));
            $ref = strtr($ref, ['O' => '7', '0' => '8', 'I' => '9', 'L' => '6']);
        } while (LicenseApplication::where('reference', $ref)->exists());

        return $ref;
    }

    /** Only the allowed, missing fields can be edited by the citizen. */
    public function saveExtra(User $citizen, LicenseApplication $app, array $input): LicenseApplication
    {
        $this->assertEditable($citizen, $app);
        $rules = ['license_class' => ['nullable', Rule::in(config('licensing.license_classes'))]];
        foreach (self::EXTRA_FIELDS as $key => $label) {
            $rules[$key] = ['nullable', 'string', 'max:120'];
        }
        $rules['name_en'][] = 'regex:/^[A-Za-z][A-Za-z \-\'.]{2,118}$/';
        $rules['blood_type'] = ['nullable', Rule::in(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'])];
        $rules['marital_status'] = ['nullable', Rule::in(['أعزب', 'متزوج', 'مطلق', 'أرمل'])];
        $rules['religion'] = ['nullable', Rule::in(['مسلم', 'غير مسلم'])];
        $rules['alternate_phone'] = ['nullable', 'regex:/^\+?[0-9]{7,15}$/'];
        $v = validator($input, $rules, ['regex' => 'صيغة غير صحيحة.', 'in' => 'قيمة غير صالحة.'])->validate();
        $class = $v['license_class'] ?? null;
        unset($v['license_class']);
        $app->extra_data = array_merge($app->extra_data ?? [], array_filter($v, fn ($x) => $x !== null && $x !== ''));
        if ($class) {
            $app->license_class = $class;
        }
        $app->save();
        $this->audit->record('license_application.updated', 'license_application', $app->id, $citizen, 'success', ['changed_fields' => array_keys($v)]);

        return $app;
    }

    public function assertEditable(User $citizen, LicenseApplication $app): void
    {
        abort_unless((int) $app->user_id === (int) $citizen->id, 404);
        if (! $app->isEditableByCitizen()) {
            throw ValidationException::withMessages(['application' => 'لا يمكن تعديل الطلب بعد إرساله.']);
        }
    }

    /** Status of each exam requirement for the progress UI. */
    public function examStates(LicenseApplication $app): array
    {
        $models = ['medical' => MedicalExam::class, 'theory' => TheoryExam::class, 'practical' => PracticalExam::class];
        $out = [];
        foreach ($models as $type => $model) {
            $code = $app->codeFor($type);
            $state = 'incomplete';
            if ($code && $code->status !== 'revoked' && ! $code->isExpired()) {
                $state = 'complete';
            } elseif ($code && $code->status !== 'revoked' && $code->isExpired()) {
                $state = 'expired';
            } elseif (VerificationCode::where('national_id', $app->national_id)->where('exam_type', $type)->where('status', '!=', 'revoked')->where('expires_at', '<', now())->exists()
                && ! VerificationCode::where('national_id', $app->national_id)->where('exam_type', $type)->where('status', 'active')->where('expires_at', '>=', now())->exists()) {
                $state = 'expired';
            } elseif ($model::where('national_id', $app->national_id)->where('status', 'pending_approval')->exists()) {
                $state = 'pending_approval';
            }
            $exam = $code?->exam();
            $out[$type] = ['state' => $state, 'label' => config("licensing.types.$type.label"), 'code' => $code, 'exam' => $exam];
        }

        return $out;
    }

    public const STATE_LABELS = ['incomplete' => 'غير مكتمل', 'complete' => 'مكتمل', 'pending_approval' => 'بانتظار الاعتماد', 'expired' => 'منتهي الصلاحية'];

    /** @return array{percent:int, done:int, total:int, items:array, missing:array} */
    public function progress(LicenseApplication $app): array
    {
        $states = $this->examStates($app);
        $extra = $app->extra_data ?? [];
        $extraOk = collect(self::REQUIRED_EXTRA)->every(fn ($k) => filled($extra[$k] ?? null));
        $classOk = filled($app->license_class) && $this->classCompatible($app, $states);
        $items = [
            'medical' => $states['medical']['state'] === 'complete',
            'theory' => $states['theory']['state'] === 'complete',
            'practical' => $states['practical']['state'] === 'complete',
            'extra' => $extraOk,
            'class' => $classOk,
        ];
        $done = count(array_filter($items));
        $missing = [];
        foreach ($states as $t => $s) {
            if ($s['state'] !== 'complete') {
                $missing[] = 'أدخل كود '.$s['label'].' ('.self::STATE_LABELS[$s['state']].')';
            }
        }
        if (! $extraOk) {
            $missing[] = 'استكمل البيانات الناقصة المطلوبة';
        }
        if (! filled($app->license_class)) {
            $missing[] = 'حدد فئة الرخصة';
        } elseif (! $classOk && $states['practical']['state'] === 'complete') {
            $missing[] = 'فئة الرخصة المختارة لا تطابق فئة اختبار القيادة العملي';
        }

        return ['percent' => (int) round($done * 100 / count($items)), 'done' => $done, 'total' => count($items), 'items' => $items, 'missing' => $missing, 'states' => $states];
    }

    private function classCompatible(LicenseApplication $app, array $states): bool
    {
        $practical = $states['practical']['exam'] ?? null;

        return $practical && $practical->license_class === $app->license_class;
    }

    public function submit(User $citizen, LicenseApplication $app, bool $declared): LicenseApplication
    {
        $this->assertEditable($citizen, $app);

        return DB::transaction(function () use ($citizen, $app, $declared) {
            $locked = LicenseApplication::whereKey($app->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isEditableByCitizen()) {
                throw ValidationException::withMessages(['application' => 'تم إرسال الطلب سابقًا.']);
            }
            if (! $declared) {
                throw ValidationException::withMessages(['declaration' => 'يجب الإقرار بصحة البيانات قبل الإرسال.']);
            }
            // re-validate every requirement on the server (codes may have expired or been revoked since entry)
            $progress = $this->progress($locked);
            if ($progress['missing'] !== []) {
                throw ValidationException::withMessages(['application' => 'لم تكتمل المتطلبات: '.implode('، ', $progress['missing']).'.']);
            }
            $ids = array_filter([$locked->medical_code_id, $locked->theory_code_id, $locked->practical_code_id]);
            $codes = VerificationCode::whereIn('id', $ids)->lockForUpdate()->get();
            foreach ($codes as $code) {
                if ($code->national_id !== $locked->national_id || (int) $code->license_application_id !== (int) $locked->id || $code->status === 'revoked' || $code->isExpired()) {
                    throw ValidationException::withMessages(['application' => 'أحد الأكواد لم يعد صالحًا. أعد إدخال الأكواد.']);
                }
                $code->forceFill(['status' => 'used', 'used_at' => now()])->save();
                $this->audit->record('license_code.used.'.$code->exam_type, 'verification_code', $code->id, $citizen, 'success', ['action' => 'used', 'status' => 'used']);
            }
            $person = $this->civil->personOrFail($locked->national_id);
            $locked->personal_data = $this->civil->profile($person, $citizen); // fresh snapshot at submission
            $locked->forceFill(['status' => 'submitted', 'declared_at' => now(), 'submitted_at' => now(), 'citizen_visible_reason' => null, 'version' => $locked->version + 1])->save();
            $this->audit->record('license_application.submitted', 'license_application', $locked->id, $citizen, 'success', ['action' => 'submitted', 'status' => 'submitted']);
            $this->updates->notify($citizen, 'license-app-submitted:'.$locked->id.':'.$locked->version, 'license_application', 'تم استلام طلب رخصة القيادة', 'رقم المعاملة: '.$locked->reference.'. يمكنك متابعة حالة الطلب من حسابك.');

            return $locked;
        });
    }

    /** Traffic officer decisions: return | reject | refer */
    public function officerDecision(User $officer, LicenseApplication $app, string $action, ?string $reason): LicenseApplication
    {
        return $this->decide($officer, $app, ['submitted'], $action, $reason, ['return' => 'returned', 'reject' => 'rejected', 'refer' => 'referred'], 'officer');
    }

    public function headDecision(User $head, LicenseApplication $app, string $action, ?string $reason): LicenseApplication
    {
        if ($action === 'approve') {
            return app(LicenseIssuer::class)->issue($head, $app, $reason);
        }

        return $this->decide($head, $app, ['referred'], $action, $reason, ['return' => 'returned', 'reject' => 'rejected'], 'head');
    }

    private function decide(User $actor, LicenseApplication $app, array $from, string $action, ?string $reason, array $map, string $who): LicenseApplication
    {
        if (! isset($map[$action])) {
            abort(422);
        }
        if (in_array($action, ['return', 'reject'], true) && trim((string) $reason) === '') {
            throw ValidationException::withMessages(['reason' => 'اكتب سبب القرار ليظهر للمواطن.']);
        }

        return DB::transaction(function () use ($actor, $app, $from, $action, $reason, $map, $who) {
            $locked = LicenseApplication::whereKey($app->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, $from, true)) {
                throw ValidationException::withMessages(['application' => 'حالة الطلب لا تسمح بهذا الإجراء.']);
            }
            $new = $map[$action];
            $update = ['status' => $new, 'version' => $locked->version + 1, "{$who}_id" => $actor->id, "{$who}_note" => $reason];
            if ($new === 'referred') {
                $update['referred_at'] = now();
            } else {
                $update['decided_at'] = now();
                $update['citizen_visible_reason'] = $reason;
            }
            $locked->forceFill($update)->save();
            if ($new === 'returned') {
                // return codes to the same application so work is preserved; citizen can edit again
                VerificationCode::whereIn('id', array_filter([$locked->medical_code_id, $locked->theory_code_id, $locked->practical_code_id]))
                    ->where('status', 'used')->update(['status' => 'active', 'used_at' => null]);
            }
            $this->audit->record('license_application.'.$action, 'license_application', $locked->id, $actor, 'success', ['action' => $action, 'from_status' => $from[0], 'to_status' => $new]);
            $citizen = User::find($locked->user_id);
            $msg = ['returned' => 'أُعيد طلبك للاستكمال: ', 'rejected' => 'تم رفض الطلب: ', 'referred' => 'أُحيل طلبك للاعتماد النهائي.'][$new];
            if ($citizen) {
                $this->updates->notify($citizen, 'license-app:'.$locked->id.':'.$locked->version, 'license_application', 'تحديث طلب رخصة القيادة '.$locked->reference, $msg.($new === 'referred' ? '' : $reason));
            }

            return $locked;
        });
    }
}
