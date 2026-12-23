<?php

namespace App\Services\Licensing;

use App\Models\LicenseExam;
use App\Models\User;
use App\Models\VerificationCode;
use App\Services\Oversight\AuditTrail;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Recording and approving exam results in the simulated partner systems. */
final class ExamService
{
    public const MEDICAL_OPTIONS = [
        'upper_limbs' => ['سليمة', 'إعاقة بسيطة', 'إعاقة كبيرة'],
        'lower_limbs' => ['سليمة', 'إعاقة بسيطة', 'إعاقة كبيرة'],
        'disability' => ['لا توجد', 'توجد إعاقة'],
        'vision' => ['سليم', 'يحتاج نظارة', 'ضعيف جدًا'],
        'hearing' => ['سليم', 'ضعيف', 'فاقد'],
        'psychological' => ['مستقرة', 'غير مستقرة'],
        'physical' => ['لائقة', 'غير لائقة'],
    ];

    public const THEORY_FIELDS = ['traffic_rules_score' => 'قواعد المرور', 'signs_score' => 'الإشارات المرورية', 'mechanics_score' => 'مبادئ ميكانيكية المركبات', 'first_aid_score' => 'الإسعافات الأولية'];

    public const PRACTICAL_FIELDS = [
        'vehicle_control_score' => 'التحكم بالمركبة', 'start_stop_score' => 'الانطلاق والتوقف', 'signals_score' => 'الالتزام بالإشارات المرورية',
        'turning_score' => 'الالتفاف وتغيير المسار', 'reversing_score' => 'الرجوع للخلف', 'parking_score' => 'ركن المركبة', 'safe_driving_score' => 'القيادة الآمنة',
    ];

    public function __construct(private CivilLookup $civil, private CodeService $codes, private AuditTrail $audit) {}

    public function record(User $staff, string $type, array $input): LicenseExam
    {
        if (! Partners::canRecord($staff) || Partners::examTypeFor($staff) !== $type) {
            abort(403);
        }
        $person = $this->civil->personOrFail((string) ($input['national_id'] ?? ''));
        $class = Partners::modelFor($type);
        $base = [
            'institution_id' => $staff->institution_id, 'person_id' => $person->id, 'national_id' => $person->national_id,
            'examiner_id' => $staff->id, 'examiner_name' => $staff->name, 'status' => 'pending_approval',
        ];
        $data = match ($type) {
            'medical' => $this->medical($input),
            'theory' => $this->theory($input),
            'practical' => $this->practical($input),
        };
        $exam = (new $class)->forceFill($base + $data);
        $exam->save();
        $this->audit->record("license_exam.recorded.$type", 'license_exam', $exam->id, $staff, 'success', ['action' => 'recorded', 'status' => 'pending_approval']);

        return $exam;
    }

    private function medical(array $in): array
    {
        $rules = ['outcome' => ['required', Rule::in(['fit', 'unfit'])], 'uses_glasses' => ['nullable', 'boolean'], 'notes' => ['nullable', 'string', 'max:1000'], 'examined_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today']];
        foreach (self::MEDICAL_OPTIONS as $field => $options) {
            $rules[$field] = ['required', Rule::in($options)];
        }
        $v = validator($in, $rules, ['required' => 'الحقل مطلوب.', 'in' => 'قيمة غير صالحة.'])->validate();
        $blocking = $v['upper_limbs'] === 'إعاقة كبيرة' || $v['lower_limbs'] === 'إعاقة كبيرة' || $v['vision'] === 'ضعيف جدًا'
            || $v['hearing'] === 'فاقد' || $v['psychological'] === 'غير مستقرة' || $v['physical'] === 'غير لائقة';
        if ($v['outcome'] === 'fit' && $blocking) {
            throw ValidationException::withMessages(['outcome' => 'لا يمكن تسجيل «لائق طبيًا» مع وجود حالات مانعة في نتائج الفحص.']);
        }
        $v['uses_glasses'] = (bool) ($v['uses_glasses'] ?? false);

        return $v;
    }

    private function theory(array $in): array
    {
        $rules = ['notes' => ['nullable', 'string', 'max:1000'], 'tested_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today']];
        foreach (array_keys(self::THEORY_FIELDS) as $f) {
            $rules[$f] = ['required', 'integer', 'between:0,25'];
        }
        $v = validator($in, $rules, ['required' => 'الحقل مطلوب.', 'between' => 'الدرجة بين 0 و 25.', 'integer' => 'أدخل رقمًا صحيحًا.'])->validate();
        $v['total_score'] = array_sum(array_intersect_key($v, self::THEORY_FIELDS));
        $v['passed'] = $v['total_score'] >= (int) config('licensing.theory_pass_mark');

        return $v;
    }

    private function practical(array $in): array
    {
        $rules = ['license_class' => ['required', Rule::in(config('licensing.license_classes'))], 'notes' => ['nullable', 'string', 'max:1000'], 'tested_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today']];
        foreach (array_keys(self::PRACTICAL_FIELDS) as $f) {
            $rules[$f] = ['required', 'integer', 'between:0,10'];
        }
        $v = validator($in, $rules, ['required' => 'الحقل مطلوب.', 'between' => 'الدرجة بين 0 و 10.', 'integer' => 'أدخل رقمًا صحيحًا.', 'in' => 'فئة غير صالحة.'])->validate();
        $scores = array_intersect_key($v, self::PRACTICAL_FIELDS);
        $v['total_score'] = (int) round(array_sum($scores) * 100 / (10 * count($scores)));
        $v['passed'] = $v['total_score'] >= (int) config('licensing.practical_pass_mark') && min($scores) >= (int) config('licensing.practical_min_criterion');

        return $v;
    }

    /** Approve; issue a code only when the result is positive. Returns the code or null. */
    public function approve(User $staff, LicenseExam $exam): ?VerificationCode
    {
        return DB::transaction(function () use ($staff, $exam) {
            $locked = $exam::whereKey($exam->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending_approval') {
                throw ValidationException::withMessages(['exam' => 'تم اعتماد هذه النتيجة سابقًا.']);
            }
            $locked->forceFill(['status' => 'approved', 'approved_at' => now(), 'approved_by' => $staff->id])->save();
            $type = $locked::examType();
            $this->audit->record("license_exam.approved.$type", 'license_exam', $locked->id, $staff, 'success', ['action' => 'approved', 'status' => 'approved']);

            return $locked->isPositive() ? $this->codes->issue($locked, $staff) : null;
        });
    }
}
