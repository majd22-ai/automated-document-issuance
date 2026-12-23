<?php

namespace App\Services\Licensing;

use App\Models\Institution;
use App\Models\LicenseExam;
use App\Models\MedicalExam;
use App\Models\PracticalExam;
use App\Models\TheoryExam;
use App\Models\User;

/** Role / institution helpers for the simulated partner systems. */
final class Partners
{
    public const RECORDER_ROLES = ['doctor' => 'medical', 'theory_examiner' => 'theory', 'practical_examiner' => 'practical'];

    public const MANAGER_ROLES = ['medical_manager', 'exam_center_manager'];

    public const TRAFFIC_ROLES = ['traffic_officer', 'license_head'];

    public const ALL_ROLES = ['doctor', 'medical_manager', 'theory_examiner', 'practical_examiner', 'exam_center_manager', 'traffic_officer', 'license_head'];

    public const ROLE_LABELS = [
        'doctor' => 'الطبيب المختص', 'medical_manager' => 'مدير الجهة الطبية', 'theory_examiner' => 'موظف الاختبار النظري',
        'practical_examiner' => 'مختبر القيادة العملي', 'exam_center_manager' => 'مدير مركز الاختبارات',
        'traffic_officer' => 'موظف المرور', 'license_head' => 'رئيس قسم الرخص',
    ];

    public static function modelFor(string $type): string
    {
        return match ($type) {
            'medical' => MedicalExam::class, 'theory' => TheoryExam::class, 'practical' => PracticalExam::class,
            default => abort(404),
        };
    }

    /** Exam type that the user's partner system handles, or null. */
    public static function examTypeFor(User $user): ?string
    {
        if (isset(self::RECORDER_ROLES[$user->role])) {
            return self::RECORDER_ROLES[$user->role];
        }
        if ($user->role === 'medical_manager') {
            return 'medical';
        }
        if ($user->role === 'exam_center_manager') {
            $type = Institution::whereKey($user->institution_id)->value('type');

            return match ($type) {'theory_center' => 'theory', 'practical_center' => 'practical', default => null};
        }

        return null;
    }

    public static function canRecord(User $user): bool
    {
        return isset(self::RECORDER_ROLES[$user->role]) && self::institutionOk($user);
    }

    public static function canManage(User $user): bool
    {
        return in_array($user->role, self::MANAGER_ROLES, true) && self::institutionOk($user);
    }

    public static function institutionOk(User $user): bool
    {
        return $user->is_active && $user->institution_id && Institution::whereKey($user->institution_id)->where('is_active', true)->exists();
    }

    public static function sameScope(User $user, LicenseExam $exam): bool
    {
        return self::institutionOk($user)
            && (int) $user->institution_id === (int) $exam->institution_id
            && self::examTypeFor($user) === $exam::examType();
    }
}
