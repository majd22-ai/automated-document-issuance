<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\Registration\MockCivilSystems;
use App\Support\ArabicNameNormalizer;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    protected static function booted(): void
    {
        static::saving(function (self $user): void {
            if (($user->isDirty('name') || $user->normalized_name === null) && ArabicNameNormalizer::hasNormalizedColumn($user->getTable())) {
                $user->normalized_name = ArabicNameNormalizer::normalize($user->name);
            }
        });
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CitizenDocument::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(CitizenAttachment::class);
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(CitizenServiceRequest::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(CitizenAppointment::class);
    }

    public function examinations(): HasMany
    {
        return $this->hasMany(MedicalExamination::class);
    }

    public function charges(): HasMany
    {
        return $this->hasMany(RequestCharge::class);
    }

    public function reviewPermissions(): HasMany
    {
        return $this->hasMany(ServiceReviewPermission::class);
    }

    public function activationRequest()
    {
        return $this->hasOne(CitizenActivationRequest::class);
    }

    public function canReviewService(?int $serviceId, string $ability): bool
    {
        return $this->is_active && $this->role === 'employee' && $serviceId && in_array($ability, ['can_review', 'can_approve', 'can_assign', 'can_issue', 'can_deliver', 'can_verify', 'can_activate', 'can_manage_finance', 'can_manage_medical', 'can_manage_tests'], true)
            && $this->reviewPermissions()->where('government_service_id', $serviceId)->where($ability, true)->exists();
    }

    public function canAccessDemoCivilRegistry(): bool
    {
        return $this->is_active && $this->role === 'employee'
            && (bool) $this->can_access_demo_civil_registry;
    }

    public function missingCitizenFields(): array
    {
        $missing = [];
        foreach (['name' => 'الاسم الكامل', 'username' => 'الرقم الوطني', 'email' => 'البريد الإلكتروني'] as $field => $label) {
            $value = $field === 'username' ? $this->nationalIdentity() : $this->{$field};
            if (trim((string) $value) === '') {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    /** Legacy accounts used username as national ID. New accounts keep them strictly separate. */
    public function matchesSimulationRecord(object $record): bool
    {
        $normalize = static fn (string $name): string => (string) preg_replace('/[\s\p{Mn}\x{0640}]+/u', '', $name);

        return $this->role === 'citizen'
            && (int) $this->mock_person_id === (int) $record->id
            && $normalize($this->name) === $normalize($record->name)
            && (! $this->national_id || ! $record->national_id || $this->national_id === $record->national_id);
    }

    public static function simulationEmail(int $person): string
    {
        return 'civil-'.$person.'@simulation.example.test';
    }

    public function nationalIdentity(): ?string
    {
        return $this->national_id ?: ($this->registration_status === null ? $this->username : null);
    }

    public function allowsCitizenService(GovernmentService $service): bool
    {
        if ($this->activation_source && ! MockCivilSystems::enabled()) {
            return false;
        }
        if ($this->registration_status === null) {
            return true; // Preserve legacy per-service assessment policy; do not claim global verification.
        }

        // Birth-certificate path: only identity first-issue and birth-certificate issuance are allowed
        if ($this->identity_path === 'birth_certificate') {
            return in_array($service->code, ['identity-first-issue', 'birth-certificate-first-issue'], true);
        }

        return $this->registration_status === 'initial_account'
            ? in_array($service->code, ['identity-first-issue', 'birth-certificate-first-issue'], true)
            : $this->hasActivatedIdentity();
    }

    public function isBirthCertificatePath(): bool
    {
        return $this->identity_path === 'birth_certificate';
    }

    public function hasActivatedIdentity(): bool
    {
        if (in_array($this->activation_source, ['automated_local_mock', 'employee_local_mock'], true) && ! MockCivilSystems::enabled()) {
            return false;
        }

        return $this->registration_status === 'active' && $this->account_activated_at?->lte(now()) && $this->identity_verified_at?->lte(now()) && filled($this->national_id);
    }

    public function needsCitizenActivation(): bool
    {
        return $this->role === 'citizen' && $this->registration_status !== null && $this->registration_status !== 'initial_account' && ! $this->hasActivatedIdentity();
    }

    public function accountStatusLabel(): string
    {
        if (in_array($this->activation_source, ['automated_local_mock', 'employee_local_mock'], true) && $this->hasActivatedIdentity()) {
            return 'حساب مفعّل تجريبيًا — مصدره محاكاة محلية';
        }

        return match ($this->registration_status) {
            'pending_activation' => 'بانتظار استكمال التفعيل',
            'under_review' => 'قيد مراجعة الموظف المختص',
            'action_required' => 'يحتاج إلى استكمال إجراء',
            'suspended' => 'حساب موقوف',
            'initial_account' => 'حساب أولي — إصدار بطاقة شخصية أو شهادة ميلاد لأول مرة فقط',
            'review_required' => 'الحساب يحتاج إلى مراجعة آمنة لدى الجهة المختصة',
            'active' => $this->hasActivatedIdentity() ? 'حساب مفعّل وهوية مؤكدة بإجراء إداري موثق' : 'حساب مفعّل — توثيق الهوية لم يكتمل',
            null => 'حساب سابق — يخضع للتحقق المعتمد لكل خدمة',
            default => 'بانتظار التحقق الإلكتروني ومراجعة التفعيل',
        };
    }

    public function accountConfirmations(): HasMany
    {
        return $this->hasMany(CitizenAccountConfirmation::class);
    }

    public function identityCardForms(): HasMany
    {
        return $this->hasMany(IdentityCardForm::class);
    }

    public function passportOfficeAssignments(): HasMany
    {
        return $this->hasMany(PassportOfficeEmployee::class, 'user_id');
    }

    public function passportApplications(): HasMany
    {
        return $this->hasMany(PassportApplication::class, 'applicant_user_id');
    }

    public const ROLES = ['citizen', 'employee', 'admin'];

    /** Simulated partner-system and traffic-licensing roles (separate dashboards). */
    public const PARTNER_ROLES = ['doctor', 'medical_manager', 'theory_examiner', 'practical_examiner', 'exam_center_manager', 'traffic_officer', 'license_head'];

    protected $attributes = ['role' => 'citizen', 'is_active' => true];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'phone',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'can_export_reports' => 'boolean',
            'can_access_demo_civil_registry' => 'boolean',
            'last_login_at' => 'datetime',
            'auth_version' => 'integer',
            'phone_verified_at' => 'datetime',
            'account_activated_at' => 'datetime',
            'identity_verified_at' => 'datetime',
        ];
    }
}
