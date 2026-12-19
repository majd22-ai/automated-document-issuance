<?php

namespace App\Http\Requests;

use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PreviewServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', CitizenServiceRequest::class) ?? false;
    }

    public static function payloadRules(GovernmentService $service): array
    {
        $fields = $service->application_fields ?? [];
        if (in_array($service->code, ['identity-first-issue', 'identity-renewal'], true)) {
            foreach (config('identity_card.fields') as $group) {
                foreach ($group as $key => $field) {
                    if (! in_array($key, array_column($fields, 'key'), true)) {
                        $fields[] = ['key' => $key, 'type' => ($field['type'] ?? '') === 'date' ? 'date' : 'text', 'required' => false, 'max_length' => 200];
                    }
                }
            }
        }
        if ($service->code === 'identity-renewal') {
            // Versioned renewal forms enforce selection themselves; historical generic requests remain valid.
            $fields[] = ['key' => 'previous_document_id', 'type' => 'integer', 'required' => false];
            $existing = array_column($fields, 'key');
            if (! in_array('national_id', $existing, true)) {
                $fields[] = ['key' => 'national_id', 'type' => 'text', 'required' => false, 'max_length' => 30];
            }
            if (! in_array('birth_date', $existing, true)) {
                $fields[] = ['key' => 'birth_date', 'type' => 'date', 'required' => false];
            }
        }
        if (\App\Services\DocumentRenewal::applies($service)) {
            $fields[] = ['key' => 'previous_document_id', 'type' => 'integer', 'required' => true];
        }
        if ($service->code === 'license-first-issue') {
            $existing = array_column($fields, 'key');
            foreach (['license_class', 'city', 'residence_address', 'street', 'building_number', 'alternate_phone', 'social_status', 'education_level', 'blood_type', 'relative_one_name', 'relative_one_relation', 'relative_one_phone', 'relative_two_name', 'relative_two_relation', 'relative_two_phone', 'training_completed'] as $key) {
                if (! in_array($key, $existing, true)) {
                    $fields[] = ['key' => $key, 'type' => $key === 'training_completed' ? 'boolean' : 'text', 'required' => false, 'max_length' => 200];
                }
            }
        }
        if ($service->code === 'identity-lost' && \App\Services\LostCardWorkflow::enabled()) {
            $existing = array_column($fields, 'key');
            foreach (['applicant_name', 'phone', 'birth_date', 'birth_place', 'loss_circumstances',
                'given_name', 'father_name', 'grandfather_name', 'family_name', 'issuing_governorate',
                'issuing_center', 'signature', 'national_id', 'lost_card_number', 'loss_reference',
                'police_reference', 'notice_reference', 'notice_issue', 'notice_page', 'notice_published_on', 'previous_issued_on', 'lost_on', 'loss_place'] as $key) {
                if (! in_array($key, $existing, true)) {
                    $fields[] = ['key' => $key, 'type' => match ($key) {
                        'notice_page' => 'integer',
                        'notice_published_on', 'previous_issued_on', 'lost_on' => 'date',
                        default => 'text',
                    }, 'required' => false, 'max_length' => $key === 'loss_circumstances' ? 1000 : 255];
                }
            }
        }
        $rules = ['data' => ['sometimes', 'array', $fields ? 'array:'.implode(',', array_column($fields, 'key')) : 'size:0'], 'notes' => ['nullable', 'string', 'max:2000']];
        foreach ($fields as $field) {
            $typeRule = match ($field['type']) {
                'text', 'textarea' => ['string', 'max:'.($field['max_length'] ?? 1000)],
                'integer' => ['integer'],
                'date' => ['date_format:Y-m-d'],
                'boolean' => ['boolean'],
                'select' => ['string', \Illuminate\Validation\Rule::in($field['options'] ?? [])],
                default => ['prohibited'],
            };
            $rules['data.'.$field['key']] = [($field['required'] ?? false) ? 'required' : 'nullable', ...$typeRule];
        }
        if ($service->code === 'birth-certificate-first-issue') {
            $rules['data.child_gender'] = ['required', Rule::in(['ذكر', 'أنثى'])];
            $rules['data.birth_date'][] = 'before_or_equal:today';
            $rules['data.birth_record_date'] = ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'];
        }
        if ($service->code === 'license-first-issue') {
            $rules['data.license_class'] = ['required', 'string', 'max:80'];
            foreach (['city', 'residence_address', 'street', 'building_number', 'alternate_phone', 'social_status', 'education_level', 'blood_type', 'relative_one_name', 'relative_one_relation', 'relative_one_phone', 'relative_two_name', 'relative_two_relation', 'relative_two_phone'] as $key) {
                $rules['data.'.$key] = ['nullable', 'string', 'max:200'];
            }
            $configuredClasses = $service->workflow_rules['license_classes'] ?? [];
            if (is_array($configuredClasses) && $configuredClasses !== []) {
                $rules['data.license_class'][] = \Illuminate\Validation\Rule::in($configuredClasses);
            }
        }

        return $rules;
    }

    public function rules(): array
    {
        $rules = self::payloadRules($this->route('service'));
        foreach (['user_id', 'citizen_id', 'government_service_id', 'service_id', 'status', 'reference', 'request_type', 'submission_token', 'active_request_key'] as $field) {
            $rules[$field] = ['missing'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return ['data.*.required' => 'أكمل بيانات الطلب المطلوبة للخدمة.', 'data.array' => 'بيانات الطلب تحتوي حقولًا غير مسموح بها.', '*.missing' => 'هوية المواطن والخدمة والحالة يحددها الخادم فقط.'];
    }
}
