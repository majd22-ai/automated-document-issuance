<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordMedicalExaminationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'employee' && $this->user()->is_active;
    }

    public function rules(): array
    {
        return ['expected_id' => ['required', 'integer', 'min:0'], 'expected_rules_version' => ['required', 'integer', 'min:1'], 'result' => ['required', Rule::in(['passed', 'failed', 'pending', 'retest'])],
            'examined_at' => ['required_if:result,passed,failed,retest', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'expires_at' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:examined_at'], 'source_reference' => ['required', 'string', 'max:255'],
            'private_notes' => ['nullable', 'string', 'max:2000'], 'medical_findings' => ['sometimes', 'array:physical_safety,limbs_safety,disability,vision,glasses,hearing,psychological,additional_reason,follow_up_at'],
            'medical_findings.physical_safety' => ['nullable', Rule::in(['normal', 'concern'])], 'medical_findings.limbs_safety' => ['nullable', Rule::in(['normal', 'concern'])],
            'medical_findings.disability' => ['nullable', Rule::in(['none', 'recorded', 'requires_review'])], 'medical_findings.vision' => ['nullable', Rule::in(['normal', 'concern'])],
            'medical_findings.glasses' => ['nullable', 'boolean'], 'medical_findings.hearing' => ['nullable', Rule::in(['normal', 'concern'])],
            'medical_findings.psychological' => ['nullable', Rule::in(['normal', 'requires_review'])], 'medical_findings.additional_reason' => ['nullable', 'string', 'max:1000'],
            'medical_findings.follow_up_at' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'citizen_appointment_id' => ['nullable', 'integer', 'min:1'], 'recorded_by' => ['missing'], 'user_id' => ['missing'], 'rules_version' => ['missing']];
    }

    public function messages(): array
    {
        return ['source_reference.required' => 'مرجع نتيجة الفحص من الجهة المختصة مطلوب.', 'examined_at.required_if' => 'تاريخ الفحص مطلوب لهذه النتيجة.', '*.missing' => 'لا يمكن تعيين بيانات التوثيق أو الملكية يدويًا.'];
    }
}
