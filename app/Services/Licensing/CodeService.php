<?php

namespace App\Services\Licensing;

use App\Models\LicenseApplication;
use App\Models\LicenseExam;
use App\Models\User;
use App\Models\VerificationCode;
use App\Services\Notifications\CitizenUpdates;
use App\Services\Oversight\AuditTrail;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Central, server-side management of exam verification codes. */
final class CodeService
{
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public function __construct(private AuditTrail $audit, private CitizenUpdates $updates, private CivilLookup $civil) {}

    public function hash(string $code): string
    {
        return hash_hmac('sha256', $this->normalize($code), (string) config('app.key'));
    }

    public function normalize(string $code): string
    {
        return strtoupper(preg_replace('/[\s_]+/u', '', trim($code)));
    }

    public function generate(string $type): string
    {
        $prefix = config("licensing.types.$type.prefix");
        $body = '';
        for ($i = 0; $i < 6; $i++) {
            $body .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $prefix.'-'.$body;
    }

    public function typeOf(string $code): ?string
    {
        $code = $this->normalize($code);
        foreach (config('licensing.types') as $type => $meta) {
            if (preg_match('/^'.$meta['prefix'].'-[A-Z0-9]{6}$/D', $code)) {
                return $type;
            }
        }

        return null;
    }

    /** Issue a code for an approved, positive exam (only). */
    public function issue(LicenseExam $exam, User $approver): VerificationCode
    {
        if ($exam->status !== 'approved' || ! $exam->isPositive()) {
            throw ValidationException::withMessages(['exam' => 'لا يصدر كود اجتياز إلا لنتيجة ناجحة ومعتمدة.']);
        }
        $type = $exam::examType();

        return DB::transaction(function () use ($exam, $approver, $type) {
            $existing = VerificationCode::where('exam_type', $type)->where('exam_id', $exam->id)->lockForUpdate()->first();
            if ($existing) {
                return $existing;
            }
            for ($attempt = 0; $attempt < 8; $attempt++) {
                $plain = $this->generate($type);
                $hash = $this->hash($plain);
                if (VerificationCode::where('code_hash', $hash)->exists()) {
                    continue;
                }
                $code = (new VerificationCode)->forceFill([
                    'code_hash' => $hash, 'code_encrypted' => Crypt::encryptString($plain),
                    'exam_type' => $type, 'exam_id' => $exam->id, 'person_id' => $exam->person_id, 'national_id' => $exam->national_id,
                    'institution_id' => $exam->institution_id, 'issued_by' => $approver->id, 'issued_at' => now(),
                    'expires_at' => now()->addDays((int) config("licensing.types.$type.ttl_days")), 'status' => 'active',
                ]);
                $code->save();
                $this->audit->record("license_code.issued.$type", 'verification_code', $code->id, $approver, 'success', ['action' => 'issued', 'status' => 'active']);
                $this->announce($code, $plain);

                return $code;
            }
            throw new \RuntimeException('تعذر توليد كود فريد.');
        });
    }

    /** In-platform notification + SMS simulation. */
    private function announce(VerificationCode $code, string $plain): void
    {
        $person = DB::table('mock_civil_persons')->where('id', $code->person_id)->first();
        $title = 'كود اجتياز: '.$code->label();
        $body = sprintf('تم اعتماد نتيجة «%s» بنجاح. الكود: %s — صالح حتى %s. استخدمه في طلب رخصة القيادة.', $code->label(), $plain, $code->expires_at->format('Y/m/d'));
        $citizen = $person ? $this->civil->citizenFor($person) : null;
        if ($citizen) {
            $this->updates->notify($citizen, 'license-code:'.$code->id, 'license_code', $title, $body);
        }
        DB::table('simulated_sms_messages')->insert([
            'user_id' => $citizen?->id, 'national_id' => $code->national_id, 'phone' => $person?->phone ?? $citizen?->phone,
            'kind' => 'license_code', 'body' => '[محاكاة SMS] '.$body, 'created_at' => now(),
        ]);
    }

    public function revoke(VerificationCode $code, User $actor): void
    {
        DB::transaction(function () use ($code, $actor) {
            $locked = VerificationCode::whereKey($code->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'used') {
                throw ValidationException::withMessages(['code' => 'لا يمكن إلغاء كود مستخدم في معاملة مقدّمة.']);
            }
            if ($locked->status === 'revoked') {
                return;
            }
            $this->release($locked);
            $locked->forceFill(['status' => 'revoked', 'revoked_at' => now(), 'revoked_by' => $actor->id])->save();
            $this->audit->record('license_code.revoked.'.$locked->exam_type, 'verification_code', $locked->id, $actor, 'success', ['action' => 'revoked', 'status' => 'revoked']);
        });
    }

    private function release(VerificationCode $code): void
    {
        if ($code->license_application_id) {
            LicenseApplication::whereKey($code->license_application_id)->where('status', '!=', 'issued')
                ->update([$code->exam_type.'_code_id' => null]);
            $code->license_application_id = null;
        }
    }

    /**
     * Server-side verification of an entered code and binding to the citizen's own application.
     * The same field is used for all three exam types.
     */
    public function redeem(User $citizen, LicenseApplication $application, string $input): VerificationCode
    {
        $key = 'license-code:'.$citizen->id;
        $max = (int) config('licensing.code_attempts.max');
        if (RateLimiter::tooManyAttempts($key, $max)) {
            $this->audit->record('license_code.locked', 'license_application', $application->id, $citizen, 'denied', ['action' => 'rate_limited']);
            throw ValidationException::withMessages(['code' => 'تجاوزت عدد المحاولات المسموح بها. حاول لاحقًا بعد '.ceil(RateLimiter::availableIn($key) / 60).' دقيقة.']);
        }
        $reason = 'unknown';
        $fail = function (string $message, string $why) use (&$reason) {
            $reason = $why;
            throw ValidationException::withMessages(['code' => $message]);
        };

        try {
            $type = $this->typeOf($input);
            if (! $type) {
                $fail('صيغة الكود غير صحيحة.', 'bad_format');
            }

            return DB::transaction(function () use ($citizen, $application, $input, $type, $fail) {
                $app = LicenseApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
                if ((int) $app->user_id !== (int) $citizen->id || ! $app->isEditableByCitizen()) {
                    $fail('لا يمكن تعديل هذا الطلب حاليًا.', 'not_editable');
                }
                $code = VerificationCode::where('code_hash', $this->hash($input))->lockForUpdate()->first();
                if (! $code || $code->exam_type !== $type) {
                    $fail('الكود غير صحيح.', 'unknown');
                }
                if ($code->national_id !== $app->national_id) {
                    $fail('الكود غير صحيح.', 'foreign_code'); // نفس الرسالة لعدم كشف ملكية الكود
                }
                if ($code->status === 'revoked') {
                    $fail('هذا الكود ملغى.', 'revoked');
                }
                if ($code->isExpired()) {
                    $fail('انتهت صلاحية هذا الكود.', 'expired');
                }
                if ($code->license_application_id && (int) $code->license_application_id !== (int) $app->id) {
                    $fail('هذا الكود مستخدم في معاملة أخرى.', 'reused');
                }
                $column = $type.'_code_id';
                if ($app->{$column} && (int) $app->{$column} !== (int) $code->id) {
                    VerificationCode::whereKey($app->{$column})->update(['license_application_id' => null]);
                }
                $code->forceFill(['license_application_id' => $app->id])->save();
                $app->forceFill([$column => $code->id])->save();
                $this->audit->record('license_code.bound.'.$type, 'verification_code', $code->id, $citizen, 'success', ['action' => 'bound', 'status' => $code->status]);

                return $code;
            });
        } catch (ValidationException $e) {
            RateLimiter::hit($key, (int) config('licensing.code_attempts.decay_seconds'));
            $this->audit->record('license_code.verify_failed', 'license_application', $application->id, $citizen, 'denied', ['action' => $reason]);
            throw $e;
        }
    }
}