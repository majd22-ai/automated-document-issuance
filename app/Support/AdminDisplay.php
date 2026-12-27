<?php

namespace App\Support;

use App\Enums\PassportApplicationStatus;
use App\Enums\ServiceRequestStatus;
use App\Models\GovernmentService;

final class AdminDisplay
{
    public static function reportValue(string $group, mixed $key): string
    {
        if ($key === null || $key === '') {
            return 'غير مصنف';
        }

        $value = (string) $key;

        return match ($group) {
            'request_statuses' => ServiceRequestStatus::tryFrom($value)?->label()
                ?? PassportApplicationStatus::tryFrom($value)?->label()
                ?? self::genericStatusLabel($value),
            'request_services', 'document_services' => self::serviceLabel($value),
            'document_statuses', 'charge_statuses', 'verification_statuses' => self::genericStatusLabel($value),
            'verification_kinds' => self::verificationKindLabel($value),
            'verification_providers' => self::providerLabel($value),
            'verification_origins' => match ($value) {
                'configured_provider' => 'مزود خدمة مهيأ',
                'simulation' => 'نظام محاكاة',
                'unknown' => 'غير موثق',
                default => $value,
            },
            default => self::genericStatusLabel($value),
        };
    }

    public static function serviceLabel(string $codeOrId): string
    {
        static $services = null;
        if ($services === null) {
            $services = GovernmentService::query()->get(['id', 'code', 'name']);
        }

        if (is_numeric($codeOrId)) {
            $match = $services->firstWhere('id', (int) $codeOrId);
            if ($match) {
                return $match->name;
            }
        }

        $match = $services->firstWhere('code', $codeOrId);
        if ($match) {
            return $match->name;
        }

        return match ($codeOrId) {
            'passport_issuance', 'passport-first-issue' => 'إصدار جواز سفر لأول مرة',
            'identity-first-issue' => 'إصدار بطاقة شخصية لأول مرة',
            'identity-renewal' => 'تجديد بطاقة شخصية',
            'identity-lost' => 'بدل فاقد بطاقة شخصية',
            'driving-license-first-issue' => 'إصدار رخصة قيادة لأول مرة',
            'birth-certificate' => 'إصدار شهادة ميلاد',
            default => $codeOrId,
        };
    }

    public static function genericStatusLabel(string $status): string
    {
        return ServiceRequestStatus::tryFrom($status)?->label()
            ?? PassportApplicationStatus::tryFrom($status)?->label()
            ?? match (strtolower($status)) {
                'active' => 'نشطة / سارية',
                'inactive' => 'غير نشطة',
                'expired' => 'منتهية الصلاحية',
                'revoked', 'cancelled' => 'ملغاة',
                'pending' => 'قيد الانتظار',
                'paid', 'confirmed' => 'مدفوعة / مؤكدة',
                'due' => 'مستحقة',
                'not_required' => 'غير مطلوبة',
                'unpaid' => 'غير مدفوعة',
                'failed' => 'فاشلة',
                'verified' => 'تم التحقق',
                'unverified' => 'غير متحقق',
                'waived' => 'معفى',
                'refunded' => 'مستردة',
                'booked' => 'محجوز',
                'no_show' => 'لم يحضر',
                'completed' => 'مكتمل',
                'draft' => 'مسودة',
                'issued' => 'صادرة',
                'superseded' => 'مستبدلة',
                default => $status,
            };
    }

    public static function verificationKindLabel(string $kind): string
    {
        return match ($kind) {
            'civil_registry' => 'التحقق من السجل المدني',
            'identity_card' => 'التحقق من البطاقة الشخصية',
            'guardian' => 'التحقق من ولي الأمر',
            'passport' => 'التحقق من الجواز',
            'biometric' => 'التحقق الحيوي والبصمة',
            'residence' => 'شهادة السكن',
            'payment' => 'التحقق من السداد',
            default => $kind,
        };
    }

    public static function providerLabel(string $provider): string
    {
        return match ($provider) {
            'local_civil_registry', 'mock_civil_registry' => 'السجل المدني المحاكى',
            'mock_wallet', 'jaib', 'jawali' => 'بوابة المحافظ الإلكترونية',
            'internal', 'local' => 'النظام الداخلي',
            default => $provider,
        };
    }

    public static function auditEventLabel(string $event): string
    {
        return match ($event) {
            'auth.login' => 'تسجيل دخول',
            'auth.logout' => 'تسجيل خروج',
            'auth.failed' => 'محاولة دخول فاشلة',
            'auth.registered' => 'تسجيل حساب جديد',
            'user.created' => 'إنشاء حساب مستخدم',
            'user.updated' => 'تحديث حساب مستخدم',
            'user.deleted' => 'حذف حساب مستخدم',
            'employee.created' => 'إضافة موظف',
            'employee.updated' => 'تحديث بيانات موظف',
            'service.updated' => 'تحديث خدمة حكومية',
            'request.created' => 'إنشاء طلب خدمة',
            'passport.application_submitted' => 'تقديم طلب جواز',
            'passport.application_resubmitted' => 'إعادة إرسال طلب جواز',
            'passport.application_needs_correction' => 'إعادة طلب جواز للاستكمال',
            'passport.application_accepted' => 'قبول مبدئي لطلب جواز',
            'passport.payment_confirmed' => 'تأكيد سداد رسوم جواز',
            'passport.document_issued' => 'إصدار وثيقة جواز تجريبية',
            'passport.document_delivered' => 'تسليم جواز السفر',
            'passport.appointment_no_show' => 'تسجيل عدم حضور لموعد الجواز',
            'passport.office_saved' => 'حفظ بيانات مكتب جوازات',
            'passport.employee_saved' => 'تحديث صلاحيات موظف جوازات',
            'passport.schedule_saved' => 'تحديث جدول مواعيد الجوازات',
            'passport.fee_saved' => 'تحديث رسوم إصدار الجواز',
            'request.submitted' => 'تقديم طلب خدمة',
            'request.reviewed' => 'مراجعة طلب خدمة',
            'request.approved' => 'اعتماد طلب خدمة',
            'request.rejected' => 'رفض طلب خدمة',
            'request.completed' => 'إكمال طلب خدمة',
            default => str_replace(['.', '_'], ' · ', $event),
        };
    }

    public static function auditSubjectLabel(?string $subjectType): string
    {
        if (! $subjectType) {
            return 'النظام';
        }

        $short = strtolower(class_basename($subjectType));

        return match ($short) {
            'user' => 'حساب مستخدم',
            'passportapplication' => 'طلب جواز سفر',
            'passportoffice' => 'مكتب جوازات',
            'passportofficeemployee' => 'موظف جوازات',
            'passportofficeschedule' => 'جدول مواعيد جوازات',
            'passportfeesetting' => 'رسوم الجواز',
            'passportappointment' => 'موعد جواز',
            'citizenservicerequest' => 'طلب خدمة',
            'citizendocument' => 'وثيقة مواطن',
            'citizenappointment' => 'موعد حضور',
            'mockwalletpayment' => 'عملية سداد محفظة',
            'governmentservice' => 'خدمة حكومية',
            'identitycardform' => 'نموذج بطاقة شخصية',
            'identitydocumentreview' => 'مراجعة وثيقة هوية',
            'lostcardcase' => 'بلاغ فقدان بطاقة',
            default => $short,
        };
    }

    public static function resultLabel(?string $result): string
    {
        return match (strtolower((string) $result)) {
            'success', 'ok' => 'نجاح',
            'failed', 'failure', 'error' => 'فشل',
            'denied', 'forbidden' => 'مرفوض',
            default => (string) ($result ?? '—'),
        };
    }

    public static function currencyLabel(?string $currency): string
    {
        $code = strtoupper(trim((string) $currency));

        return match ($code) {
            '', 'YER', 'RYR' => 'ريال يمني',
            'USD' => 'دولار أمريكي',
            'SAR' => 'ريال سعودي',
            default => (string) $currency,
        };
    }
}
