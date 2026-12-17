<?php

namespace App\Enums;

enum DocumentVerificationState: string
{
    case Valid = 'valid';
    case Expired = 'expired';
    case Revoked = 'revoked';
    case NotFound = 'not_found';

    public function label(): string
    {
        return match ($this) {
            self::Valid => 'سارية',
            self::Expired => 'منتهية الصلاحية',
            self::Revoked => 'ملغاة / غير سارية',
            self::NotFound => 'غير موجودة',
        };
    }

    public function message(): string
    {
        return match ($this) {
            self::Valid => 'الوثيقة موثقة وسارية المفعول في السجل التجريبي للمنصة.',
            self::Expired => 'الوثيقة منتهية الصلاحية وفق السجل التجريبي للمنصة.',
            self::Revoked => 'الوثيقة أو رمز التحقق ملغى أو غير سارٍ حاليًا.',
            self::NotFound => 'لم يتم العثور على أي وثيقة مطابقة للرقم أو الرمز المدخل. تأكد من صحة البيانات وحاول مجددًا.',
        };
    }
}
