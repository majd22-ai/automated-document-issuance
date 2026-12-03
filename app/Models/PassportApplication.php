<?php

namespace App\Models;

use App\Enums\PassportApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PassportApplication extends Model
{
    public const HOLDER_TYPES = [
        'self' => 'إصدار جواز لنفسي (بالغ)',
        'minor' => 'إصدار جواز لقاصر بصفتي ولي أمره',
    ];

    public const ISSUANCE_REASONS = [
        'work' => 'العمل',
        'study' => 'الدراسة',
        'tourism' => 'السياحة',
        'medical' => 'العلاج',
        'visit' => 'الزيارة',
        'other' => 'أخرى',
    ];

    public const GUARDIAN_RELATIONSHIPS = [
        'father' => 'الأب',
        'mother' => 'الأم',
        'legal_guardian' => 'وصي شرعي / ولي أمر بموجب وكالة أو حكم ولاية',
    ];

    public const CHECKLIST_ITEMS = [
        'holder_identity' => ['label' => 'تم التحقق من هوية صاحب الجواز', 'required' => true],
        'civil_registry' => ['label' => 'تم التحقق من بيانات السجل المدني', 'required' => true],
        'card_status' => ['label' => 'تم التحقق من حالة البطاقة', 'required' => true],
        'guardian_data' => ['label' => 'تم التحقق من بيانات ولي الأمر عند وجوده', 'required' => false, 'minor_only' => true],
        'birth_certificate' => ['label' => 'تم التحقق من شهادة الميلاد عند الحاجة', 'required' => false, 'minor_only' => true],
        'personal_photo' => ['label' => 'تم فحص الصورة الشخصية', 'required' => true],
        'id_cards_images' => ['label' => 'تم فحص وجهي البطاقة عند توفرها', 'required' => false],
        'additional_attachments' => ['label' => 'تم فحص المرفقات الإضافية', 'required' => false],
        'no_prior_passport' => ['label' => 'تم التحقق من عدم وجود تعارض مع جواز سابق', 'required' => true],
        'additional_data' => ['label' => 'تم التحقق من البيانات الإضافية', 'required' => true],
        'selected_office' => ['label' => 'تم التحقق من مكتب الجوازات المختار', 'required' => true],
    ];

    public const DOCUMENT_LABELS = [
        'personal_photo' => 'الصورة الشخصية الحديثة',
        'national_id_front' => 'صورة البطاقة الشخصية (الأمام)',
        'national_id_back' => 'صورة البطاقة الشخصية (الخلف)',
        'birth_certificate' => 'صورة شهادة الميلاد',
        'guardianship_proof' => 'مستند إثبات الولاية أو صلة القرابة',
        'guardian_id_front' => 'صورة بطاقة ولي الأمر (الأمام)',
        'guardian_id_back' => 'صورة بطاقة ولي الأمر (الخلف)',
        'supporting_document' => 'مستند داعم إضافي (جهة العمل / الدراسة)',
    ];

    public const EDITABLE_FIELDS = [
        'occupation' => 'المهنة',
        'education_level' => 'المؤهل العلمي',
        'employer' => 'جهة العمل',
        'current_address' => 'عنوان السكن الحالي',
        'address_district' => 'المديرية',
        'phone' => 'رقم الهاتف الأساسي',
        'alt_phone' => 'رقم الهاتف البديل',
        'email' => 'البريد الإلكتروني',
        'issuance_reason' => 'سبب إصدار الجواز',
        'issuance_reason_other' => 'تفصيل سبب الإصدار',
    ];

    protected $fillable = [
        'citizen_service_request_id',
        'application_number',
        'applicant_user_id',
        'passport_holder_type',
        'passport_holder_civil_record_id',
        'guardian_user_id',
        'guardian_civil_record_id',
        'guardian_relationship',
        'guardian_phone',
        'office_id',
        'governorate_id',
        'application_status',
        'payment_status',
        'appointment_id',
        'holder_civil_snapshot',
        'guardian_civil_snapshot',
        'civil_source',
        'civil_verified_at',
        'minor_has_national_id',
        'minor_birth_cert_number',
        'minor_birth_cert_issued_at',
        'minor_birth_cert_issuer',
        'minor_birth_record_number',
        'occupation',
        'education_level',
        'employer',
        'current_address',
        'address_governorate_id',
        'address_district',
        'phone',
        'alt_phone',
        'email',
        'issuance_reason',
        'issuance_reason_other',
        'declaration_accepted',
        'declared_at',
        'review_checklist',
        'document_previewed_at',
        'document_previewed_by',
        'staff_notes',
        'correction_fields',
        'correction_documents',
        'correction_note',
        'submitted_at',
        'reviewed_at',
        'accepted_at',
        'paid_at',
        'issued_at',
        'delivered_at',
        'delivered_by',
        'no_show_at',
        'active_holder_key',
    ];

    protected function casts(): array
    {
        return [
            'holder_civil_snapshot' => 'array',
            'guardian_civil_snapshot' => 'array',
            'civil_verified_at' => 'datetime',
            'minor_has_national_id' => 'boolean',
            'minor_birth_cert_issued_at' => 'date',
            'declaration_accepted' => 'boolean',
            'declared_at' => 'datetime',
            'review_checklist' => 'array',
            'document_previewed_at' => 'datetime',
            'correction_fields' => 'array',
            'correction_documents' => 'array',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'accepted_at' => 'datetime',
            'paid_at' => 'datetime',
            'issued_at' => 'datetime',
            'delivered_at' => 'datetime',
            'no_show_at' => 'datetime',
        ];
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(CitizenServiceRequest::class, 'citizen_service_request_id');
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applicant_user_id');
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_user_id');
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(PassportOffice::class, 'office_id');
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(ResidenceGovernorate::class, 'governorate_id');
    }

    public function addressGovernorate(): BelongsTo
    {
        return $this->belongsTo(ResidenceGovernorate::class, 'address_governorate_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(PassportApplicationAttachment::class, 'passport_application_id');
    }

    public function currentAttachments(): HasMany
    {
        return $this->hasMany(PassportApplicationAttachment::class, 'passport_application_id')
            ->where('is_current', true)
            ->with('attachment');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(PassportApplicationStatusHistory::class, 'passport_application_id')
            ->orderByDesc('occurred_at')
            ->orderByDesc('id');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(PassportApplicationCorrection::class, 'passport_application_id')
            ->orderByDesc('id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(PassportAppointment::class, 'passport_application_id')
            ->orderByDesc('id');
    }

    public function activeAppointment(): HasOne
    {
        return $this->hasOne(PassportAppointment::class, 'passport_application_id')
            ->whereIn('status', ['Pending Payment', 'Appointment Confirmed', 'No Show', 'Completed'])
            ->latestOfMany();
    }

    public function documentRecord(): HasOne
    {
        return $this->hasOne(PassportDocumentRecord::class, 'passport_application_id');
    }

    public function deliveredByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivered_by');
    }

    public function statusEnum(): PassportApplicationStatus
    {
        return PassportApplicationStatus::tryFrom($this->application_status) ?? PassportApplicationStatus::Draft;
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()->label();
    }

    public function holderName(): string
    {
        return (string) ($this->holder_civil_snapshot['name'] ?? $this->applicant?->name ?? 'غير محدد');
    }

    public function isMinor(): bool
    {
        return $this->passport_holder_type === 'minor';
    }

    public function reasonLabel(): string
    {
        $label = self::ISSUANCE_REASONS[$this->issuance_reason] ?? (string) $this->issuance_reason;
        if ($this->issuance_reason === 'other' && filled($this->issuance_reason_other)) {
            return $label . ' (' . $this->issuance_reason_other . ')';
        }

        return $label;
    }

    public function requiredChecklistKeys(): array
    {
        $keys = [];
        foreach (self::CHECKLIST_ITEMS as $key => $meta) {
            if ($meta['required']) {
                $keys[] = $key;
            } elseif (($meta['minor_only'] ?? false) && $this->isMinor()) {
                $keys[] = $key;
            }
        }
        if (! $this->isMinor() || $this->minor_has_national_id) {
            $keys[] = 'id_cards_images';
        }

        return $keys;
    }

    public function checklistComplete(): bool
    {
        $checked = $this->review_checklist ?? [];
        foreach ($this->requiredChecklistKeys() as $key) {
            if (empty($checked[$key])) {
                return false;
            }
        }

        return true;
    }
}
