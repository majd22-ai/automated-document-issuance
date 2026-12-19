<?php

namespace App\Services\Identity;

use App\Enums\RequirementState;
use App\Models\CitizenAttachment;
use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\IdentityCardForm;
use App\Models\User;
use App\Services\Requirements\PriorDocumentRequirements;
use App\Services\Requirements\RequirementResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class IdentityRenewals
{
    public function notifyPaid(CitizenServiceRequest $request): void
    {
        $request->appointments()->where('status', 'booked')->update(['status' => 'confirmed']);
        $visit = $request->appointments()->whereIn('status', ['booked', 'confirmed'])->with('slot')->latest('id')->first()?->slot;
        $visitDetails = $visit
            ? ' الموعد المحدد من الموظف: '.$visit->starts_at->setTimezone(config('operations.timezone'))->format('Y-m-d H:i').' في '.$visit->center.'.'
            : '';
        $isLost = $request->service_code === 'identity-lost';
        $serviceLabel = $isLost ? 'استخراج بطاقة شخصية بدل فاقد' : 'تجديد البطاقة الشخصية';
        app(IdentityJourney::class)->notify($request->citizen, $request, 'identity-renewal-paid:'.$request->id,
            'تم قبول طلبك بنجاح',
            'تم سداد رسوم طلب '.$serviceLabel.' رقم '.$request->reference.' بنجاح.'.$visitDetails.' افتح التفاصيل للاطلاع على بيانات الطلب والموعد وخطوات استلام الوثيقة والنموذج الإلكتروني.',
            'renewal_paid');
    }

    public function create(User $actor): IdentityCardForm
    {
        return DB::transaction(function () use ($actor) {
            $actor = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            $service = GovernmentService::where('code', 'identity-renewal')->firstOrFail();
            abort_unless($actor->is_active && $actor->role === 'citizen' && $actor->allowsCitizenService($service), 403);
            abort_unless($service->is_active && $service->rules_approved, 404);
            $form = IdentityCardForm::where('user_id', $actor->id)->where('government_service_id', $service->id)->whereNull('submitted_at')->first();
            if (! $form) {
                $source = IdentityCardForm::where('user_id', $actor->id)->whereNotNull('submitted_at')->latest('id')->first();
                $form = new IdentityCardForm;
                $data = array_intersect_key($source?->data ?? [], config('identity_card.fields.3'));
                $form->forceFill(['user_id' => $actor->id, 'government_service_id' => $service->id, 'reference' => 'RENEW-'.Str::ulid(),
                    'status' => 'draft', 'journey_version' => 1, 'current_step' => 4, 'version' => 1,
                    'data' => array_replace($data, ['applicant_name' => $actor->name, 'phone' => $actor->phone])])->save();
            }
            return $form;
        });
    }

    public function lookup(IdentityCardForm $form, User $citizen, string $input): void
    {
        $nationalId = strtr(trim($input), array_combine(preg_split('//u', '٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹', -1, PREG_SPLIT_NO_EMPTY), str_split('01234567890123456789')));
        if (! ctype_digit($nationalId) || $nationalId !== $citizen->nationalIdentity()) {
            throw ValidationException::withMessages(['national_id' => 'أدخل الرقم الوطني المرتبط بحسابك.']);
        }

        $registry = null;
        $documents = $citizen->documents()->where('document_type_code', 'identity');
        if (app()->environment(['local', 'testing']) && \App\Services\Registration\MockCivilSystems::enabled() && $citizen->mock_person_id) {
            $registry = DB::table('mock_civil_persons')->where('id', $citizen->mock_person_id)->first();
            if (! $registry || $registry->national_id !== $nationalId || ! $citizen->matchesSimulationRecord($registry)) {
                throw ValidationException::withMessages(['national_id' => 'تعذرت مطابقة الرقم الوطني مع القيد المدني المرتبط بحسابك.']);
            }
            if (! (clone $documents)->exists()) {
                $card = DB::table('mock_identity_cards')->where('person_id', $registry->id)->where('number', $nationalId)->where('status', 'expired')->lockForUpdate()->first();
                if ($card && ! CitizenDocument::where('document_number', $card->number)->exists()) {
                    $citizen->documents()->create([
                        'document_type' => 'بطاقة شخصية تجريبية',
                        'document_type_code' => 'identity',
                        'document_number' => $card->number,
                        'status' => in_array('expired', $form->service->renewal_statuses ?? [], true) ? 'expired' : 'active',
                        'issued_at' => today()->subYears(5),
                        'expires_at' => today()->subDay(),
                    ]);
                }
            }
        }

        $requirements = app(PriorDocumentRequirements::class);
        $previous = $documents->whereDoesntHave('successor')->orderByDesc('issued_at')->orderByDesc('id')->get()
            ->first(fn ($document) => $requirements->evaluate($citizen, $form->service, $document)[1] !== null);
        if (! $previous) {
            throw ValidationException::withMessages(['national_id' => 'لم يُعثر على بطاقة شخصية مرتبطة بحسابك ومستوفية لشروط التجديد.']);
        }

        $form->forceFill(['data' => array_replace($form->data ?? [], array_filter([
            'applicant_name' => $registry?->name ?? $citizen->name,
            'national_id' => $nationalId,
            'birth_date' => $registry?->birth_date ?? data_get($form->data, 'birth_date'),
            'birth_place' => $registry?->birth_place ?? data_get($form->data, 'birth_place'),
            'previous_document_id' => $previous->id,
        ], fn ($value) => $value !== null)), 'version' => $form->version + 1])->save();
    }

    public function previous(IdentityCardForm $form): ?CitizenDocument
    {
        return $form->citizen->documents()->where('document_type_code', 'identity')->find(data_get($form->data, 'previous_document_id'));
    }

    public function cardCopy(IdentityCardForm $form, bool $back = false): ?CitizenAttachment
    {
        return CitizenAttachment::where('user_id', $form->user_id)->where('government_service_id', $form->government_service_id)
            ->where('citizen_service_request_id', $form->citizen_service_request_id)->where('document_code', $back ? 'renewal_previous_card_back' : 'renewal_previous_card')->first();
    }

    public function requiresCardBack(IdentityCardForm $form): bool
    {
        return ! $form->submitted_at || (bool) data_get($form->data, 'renewal_card_sides');
    }

    public function assertCardCopies(IdentityCardForm $form): void
    {
        $front = $this->cardCopy($form);
        $back = $this->cardCopy($form, back: true);
        $requiresBack = $this->requiresCardBack($form);
        foreach (['previous_card' => $front, 'previous_card_back' => $back] as $field => $attachment) {
            if ($field === 'previous_card_back' && ! $requiresBack) {
                continue;
            }
            if (! $attachment || ! $attachment->intact()
                || in_array($attachment->review_status, ['rejected', 'replacement_required'], true)
                || ($requiresBack && ! in_array($attachment->mime_type, ['image/jpeg', 'image/png'], true))) {
                $label = $field === 'previous_card' ? 'الأمام' : 'الخلف';
                throw ValidationException::withMessages([$field => "أرفق صورة واضحة للبطاقة المنتهية من {$label}."]);
            }
        }
    }

    public function assertPrevious(IdentityCardForm $form): CitizenDocument
    {
        $previous = $this->previous($form);
        if (! $previous || $previous->successor()->exists()) {
            throw ValidationException::withMessages(['previous_document_id' => 'اختر بطاقة سابقة تخص حسابك ولم يسبق تجديدها.']);
        }
        [$check, $candidate] = app(PriorDocumentRequirements::class)->evaluate($form->citizen, $form->service, $previous);
        if (! $candidate) {
            throw ValidationException::withMessages(['previous_document_id' => $check->message]);
        }
        return $previous;
    }

    public function assertReady(IdentityCardForm $form): void
    {
        $this->assertPrevious($form);
        $this->assertCardCopies($form);
        if (($form->data['applicant_name'] ?? '') !== $form->citizen->name) {
            throw ValidationException::withMessages(['identity' => 'تغيير بيانات الهوية الأساسية يحتاج إجراء تصحيح مستقل.']);
        }
    }

    /** @return list<RequirementResult> */
    public function registryChecks(IdentityCardForm $form): array
    {
        $citizen = $form->citizen;
        $nationalId = (string) data_get($form->data, 'national_id');
        $validNumber = ctype_digit($nationalId) && $nationalId === $citizen->nationalIdentity();
        $registryAvailable = app()->environment(['local', 'testing'])
            && \App\Services\Registration\MockCivilSystems::enabled();
        $record = $registryAvailable && $citizen->mock_person_id
            ? DB::table('mock_civil_persons')->where('id', $citizen->mock_person_id)->first()
            : null;
        $registryValid = $record && $record->complete && $record->national_id === $nationalId;
        $matches = $registryValid && $citizen->matchesSimulationRecord($record)
            && $record->name === data_get($form->data, 'applicant_name')
            && $record->birth_date === data_get($form->data, 'birth_date')
            && $record->birth_place === data_get($form->data, 'birth_place');
        $registryLinked = $registryAvailable && $citizen->mock_person_id;
        $registryState = $registryLinked ? RequirementState::Unmet : RequirementState::Unverifiable;
        $currentForm = $this->requiresCardBack($form);

        return [
            new RequirementResult('renewal_national_id', 'صحة الرقم الوطني', $validNumber ? RequirementState::Met : RequirementState::Unmet,
                $validNumber ? 'الرقم صحيح الصيغة ويطابق الرقم المسجل في الحساب.' : 'الرقم مفقود أو يختلف عن الرقم المسجل في الحساب.', mandatory: $currentForm),
            new RequirementResult('renewal_civil_match', 'مطابقة الاسم والبيانات مع السجل المدني', $matches ? RequirementState::Met : $registryState,
                $matches ? 'تطابق الاسم والرقم الوطني وتاريخ الميلاد ومكانه مع القيد المرتبط.' : 'لم تُثبت مطابقة البيانات مع مصدر السجل المدني.', mandatory: $currentForm && $registryLinked),
            new RequirementResult('renewal_civil_record', 'وجود القيد المدني وصلاحيته', $registryValid ? RequirementState::Met : $registryState,
                $registryValid ? 'القيد المرتبط موجود ومكتمل في سجل المحاكاة.' : 'القيد مفقود أو ناقص أو مصدر السجل غير متاح.', mandatory: $currentForm && $registryLinked),
        ];
    }

    public function fingerprint(IdentityCardForm $form): array
    {
        return [$form->data, $this->previous($form)?->getAttributes(), $this->cardCopy($form)?->only(['id', 'version_token', 'sha256', 'review_status']),
            $this->cardCopy($form, back: true)?->only(['id', 'version_token', 'sha256', 'review_status'])];
    }
}
