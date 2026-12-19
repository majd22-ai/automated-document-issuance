<?php

namespace App\Services\Tracking;

use App\Models\CitizenServiceRequest;
use Illuminate\Support\Facades\DB;

class ApplicationTimeline
{
    public const LABELS = [
        'identity_notice' => 'إشعار للمواطن', 'identity_issue_failed' => 'تعذر إصدار الوثيقة — بانتظار المعالجة',
        'postal_paid' => 'تأكيد سداد البريد', 'identity_appointment' => 'تحديد موعد حضور الهوية',
        'identity_pickup' => 'تحديد موعد استلام البطاقة',
        'identity_arrival' => 'حضور المواطن', 'identity_evidence' => 'تسجيل دليل زيارة الهوية',
        'identity_fingerprint' => 'محاولة البصمة التجريبية', 'identity_administration' => 'قرار المراجعة الإدارية',
        'official_identity_confirmed' => 'تأكيد الموظف للإصدار الرسمي وترقية الحساب',
        'submitted' => 'تقديم الطلب', 'start' => 'بدء المراجعة', 'start_review' => 'بدء المراجعة',
        'return' => 'إعادة لاستكمال النواقص', 'requires_correction' => 'طلب استكمال نواقص / مستندات',
        'resubmit' => 'إعادة التقديم', 'accept' => 'قبول بعد المراجعة', 'reject' => 'رفض الطلب',
        'approve' => 'اعتماد تمهيدًا للإصدار', 'processing' => 'بدء تجهيز الوثيقة',
        'completed' => 'إكمال الطلب', 'complete' => 'إكمال الطلب',
        'issued' => 'إصدار سجل الوثيقة', 'delivery_selected' => 'اختيار طريقة الاستلام', 'delivery_status' => 'تحديث التسليم',
    ];

    public function rows(CitizenServiceRequest $application, bool $staffView = true)
    {
        $submission = DB::table('citizen_service_requests')->where('id', $application->id)->whereNotNull('submitted_at')->selectRaw("id, 'submitted' as action, submitted_at as occurred_at, NULL as public_reason, NULL as to_status, 0 as source_order");
        $review = DB::table('review_decisions')->where('citizen_service_request_id', $application->id)->whereIn('action', ['start', 'start_review', 'return', 'requires_correction', 'resubmit', 'accept', 'reject', 'approve', 'processing', 'completed', 'complete'])
            ->selectRaw('id, action, decided_at as occurred_at, public_reason, to_status, 1 as source_order');
        $documents = DB::table('document_events')->whereIn('citizen_document_id', $application->issuedDocument()->select('id'))->whereIn('action', ['issued', 'delivery_selected', 'delivery_status'])
            ->selectRaw('id, action, occurred_at, NULL as public_reason, to_status, 2 as source_order');

        $official = DB::table('citizen_account_confirmations')->where('citizen_service_request_id', $application->id)->where('user_id', $application->user_id)->where('action', 'confirm_issuance')->where('result', 'confirmed')
            ->selectRaw("id, 'official_identity_confirmed' as action, confirmed_at as occurred_at, NULL as public_reason, 'completed' as to_status, 3 as source_order");

        if (\App\Services\Identity\IdentityJourney::applies($application)) {
            $formId = $application->identityCardForm->id;
            $submission->unionAll(DB::table('postal_collections')->whereIn('request_charge_id', $application->charge()->select('id'))->selectRaw("id, 'postal_paid' as action, collected_at as occurred_at, NULL as public_reason, NULL as to_status, 4 as source_order"));
            if ($staffView || app(\App\Services\Identity\IdentityJourney::class)->paid($application)) {
                $appointmentAction = in_array($application->service_code, ['identity-renewal', 'identity-lost'], true) ? 'identity_pickup' : 'identity_appointment';
                $submission->unionAll(DB::table('citizen_appointments')->where('citizen_service_request_id', $application->id)
                    ->selectRaw("id, ? as action, created_at as occurred_at, NULL as public_reason, status as to_status, 5 as source_order", [$appointmentAction]));
            }
            $submission->unionAll(DB::table('identity_card_forms')->where('id', $formId)->whereNotNull('arrived_at')->selectRaw("id, 'identity_arrival' as action, arrived_at as occurred_at, NULL as public_reason, NULL as to_status, 6 as source_order"));
            $submission->unionAll(DB::table('identity_visit_evidence')->where('identity_card_form_id', $formId)->selectRaw("id, 'identity_evidence' as action, created_at as occurred_at, NULL as public_reason, status as to_status, 7 as source_order"));
            $submission->unionAll(DB::table('identity_fingerprint_operations')->where('identity_card_form_id', $formId)->selectRaw("id, 'identity_fingerprint' as action, executed_at as occurred_at, NULL as public_reason, result as to_status, 8 as source_order"));
            $submission->unionAll(DB::table('identity_administrative_decisions')->where('identity_card_form_id', $formId)->selectRaw("id, 'identity_administration' as action, decided_at as occurred_at, citizen_reason as public_reason, action as to_status, 9 as source_order"));
            $submission->unionAll(DB::table('notifications')->where('request_id', $application->id)->where('user_id', $application->user_id)->selectRaw("id, 'identity_notice' as action, created_at as occurred_at, NULL as public_reason, NULL as to_status, 10 as source_order"));
            $submission->unionAll(DB::table('audit_events')->where('subject_type', CitizenServiceRequest::class)->where('subject_id', (string) $application->id)->where('event', 'identity_issue_failed')->selectRaw("id, 'identity_issue_failed' as action, occurred_at, NULL as public_reason, NULL as to_status, 11 as source_order"));
        }

        return DB::query()->fromSub($submission->unionAll($review)->unionAll($documents)->unionAll($official), 'timeline')->orderBy('occurred_at')->orderBy('source_order')->orderBy('id')->paginate(25, ['*'], 'timeline_page')->withQueryString();
    }

    public function summary(CitizenServiceRequest $application): array
    {
        $status = (string) ($application->status ?? 'submitted');
        $charge = $application->relationLoaded('charge') ? $application->charge : $application->charge()->first();
        $feeDue = $charge && $charge->status === 'due';
        $renewalPaymentStatus = $feeDue && in_array($application->service_code, ['identity-renewal', 'identity-lost'], true)
            ? $charge->mockWalletPayments()->latest('id')->value('status')
            : null;

        $attachments = $application->relationLoaded('attachments')
            ? $application->attachments
            : $application->attachments()->get(['id', 'review_status', 'document_name']);
        $rejectedAttachments = $attachments
            ->filter(fn ($att) => in_array($att->review_status, ['rejected', 'replacement_required'], true))
            ->pluck('document_name')
            ->filter()
            ->values()
            ->all();
        $needsAttachment = $rejectedAttachments !== [];

        $issued = $application->relationLoaded('issuedDocument')
            ? $application->issuedDocument
            : $application->issuedDocument()->with('delivery')->first();
        $delivery = $issued?->delivery;

        [$label, $tone] = match (true) {
            $status === 'rejected' => ['مرفوض', 'danger'],
            $status === 'cancelled' => ['ملغى', 'muted'],
            $status === 'completed' => [$delivery?->status === 'delivered' ? 'مكتمل — تم التسليم' : (in_array($application->service_code, ['identity-renewal', 'identity-lost'], true) ? 'مكتمل — البطاقة الإلكترونية متاحة' : 'جاهز ومكتمل'), 'success'],
            $status === 'requires_correction' && $needsAttachment => ['مطلوب إعادة رفع صورة / مرفق', 'warning'],
            $status === 'requires_correction' => ['مطلوب استكمال بيانات أو مرفقات', 'warning'],
            $renewalPaymentStatus === \App\Services\Payment\MockPaymentGateway::STATUS_PENDING => ['الدفع قيد المعالجة', 'info'],
            in_array($renewalPaymentStatus, [
                \App\Services\Payment\MockPaymentGateway::STATUS_FAILED,
                \App\Services\Payment\MockPaymentGateway::STATUS_EXPIRED,
                \App\Services\Payment\MockPaymentGateway::STATUS_ALREADY_USED,
            ], true) => ['تعذّر السداد — أعد المحاولة', 'warning'],
            $feeDue => [$status === 'accepted' ? 'مقبول — بانتظار دفع الرسوم' : 'بانتظار دفع الرسوم', 'warning'],
            $needsAttachment => ['مطلوب إعادة رفع صورة / مرفق', 'warning'],
            $status === 'processing' => [$delivery?->status === 'ready' ? 'جاهز للاستلام' : 'قيد التنفيذ والتجهيز', 'info'],
            $status === 'approved' => ['معتمد — بانتظار التنفيذ والإصدار', 'info'],
            $status === 'accepted' && in_array($application->service_code, ['identity-renewal', 'identity-lost'], true) && $charge?->status === 'paid'
                => ['تم السداد — بانتظار تجهيز البطاقة', 'info'],
            $status === 'accepted' => ['مقبول مبدئياً', 'info'],
            $status === 'under_review' => ['قيد المراجعة والمعاملة', 'info'],
            default => ['مقدّم — بانتظار المراجعة', 'neutral'],
        };

        return [
            'label' => $label,
            'tone' => $tone,
            'fee_due' => (bool) $feeDue,
            'fee_amount' => $charge ? $charge->amount.' '.$charge->currency : null,
            'fee_status_label' => $charge ? $charge->statusLabel() : 'لا توجد رسوم مستحقة',
            'needs_attachment' => $needsAttachment,
            'rejected_attachments' => $rejectedAttachments,
            'issued_label' => $issued?->validityLabel(),
            'delivery_label' => $delivery?->label(),
            'delivery_status' => $delivery?->status,
        ];
    }

    /**
     * Build ordered progress stepper stages for Citizen, Employee, and Admin views.
     *
     * @return array<int, array{key: string, label: string, state: string}>
     */
    public function progress(CitizenServiceRequest $application): array
    {
        $status = (string) ($application->status ?? 'submitted');
        $summary = $this->summary($application);
        $actionRequired = $status === 'requires_correction' || $summary['fee_due'] || $summary['needs_attachment'];

        $order = ['submitted' => 1, 'under_review' => 2, 'requires_correction' => 2, 'accepted' => 3, 'approved' => 4, 'processing' => 5, 'completed' => 6];
        $rank = $order[$status] ?? 1;

        if (in_array($status, ['rejected', 'cancelled'], true)) {
            $terminalLabel = $status === 'rejected' ? 'تم رفض الطلب' : 'تم إلغاء الطلب';
            $terminalState = $status === 'rejected' ? 'danger' : 'muted';

            return [
                ['key' => 'submitted', 'label' => 'تقديم الطلب', 'state' => 'done'],
                ['key' => 'review', 'label' => 'المراجعة والمعاملة', 'state' => 'done'],
                ['key' => 'action', 'label' => 'الرسوم والمرفقات', 'state' => 'muted'],
                ['key' => 'approved', 'label' => 'الموافقة والاعتماد', 'state' => $terminalState],
                ['key' => 'processing', 'label' => 'التجهيز والتنفيذ', 'state' => 'muted'],
                ['key' => 'completed', 'label' => $terminalLabel, 'state' => $terminalState],
            ];
        }

        return [
            ['key' => 'submitted', 'label' => 'تقديم الطلب', 'state' => $rank >= 1 ? 'done' : 'pending'],
            ['key' => 'review', 'label' => 'المراجعة والمعاملة', 'state' => $rank >= 3 ? 'done' : ($rank === 2 ? 'current' : 'pending')],
            ['key' => 'action', 'label' => 'الرسوم والمرفقات', 'state' => $actionRequired ? 'warning' : ($rank >= 4 ? 'done' : ($rank === 3 ? 'current' : 'pending'))],
            ['key' => 'approved', 'label' => 'الموافقة والاعتماد', 'state' => $rank >= 5 ? 'done' : ($rank === 4 ? 'current' : 'pending')],
            ['key' => 'processing', 'label' => 'قيد التنفيذ والتجهيز', 'state' => $rank >= 6 ? 'done' : ($rank === 5 ? 'current' : 'pending')],
            ['key' => 'completed', 'label' => 'جاهز / مكتمل', 'state' => $rank >= 6 ? 'done' : 'pending'],
        ];
    }

    public function nextAction(CitizenServiceRequest $application): string
    {
        if ($application->status === 'accepted' && \App\Services\Identity\IdentityJourney::applies($application)) {
            return app(\App\Services\Identity\IdentityJourney::class)->paid($application)
                ? 'تم تأكيد السداد. تابع موعد الحضور من تفاصيل الطلب لاستكمال إجراءات البطاقة في المركز.'
                : 'قُبل الطلب مبدئيًا. سدد الفاتورة عبر البريد لعرض موعد الحضور.';
        }

        $summary = $this->summary($application);
        if ($summary['fee_due'] && in_array($application->status, ['submitted', 'under_review', 'accepted', 'approved'], true)) {
            return 'يرجى سداد الرسوم المستحقة ('.$summary['fee_amount'].') لاستكمال إجراءات تنفيذ الطلب.';
        }
        if ($summary['needs_attachment'] && $application->status !== 'rejected' && $application->status !== 'completed') {
            return 'يرجى إعادة رفع الصورة أو المرفق المطلوب ('.implode('، ', $summary['rejected_attachments']).') ثم إعادة إرسال الطلب.';
        }

        return match ($application->status) {
            'requires_correction' => 'استكمل النواقص المحددة ثم أعد تقديم الطلب للمراجعة.',
            'rejected' => 'راجع سبب الرفض المعروض. إعادة فتح هذا الطلب ليست متاحة ضمن المسار الحالي.',
            'approved' => 'الطلب معتمد وبانتظار إجراء الإصدار من الموظف المختص.',
            'processing' => $application->issuedDocument?->delivery?->status === 'awaiting_choice' ? 'اختر طريقة استلام الوثيقة من تفاصيلها.' : 'تابع حالة التجهيز والتسليم من تفاصيل الوثيقة.',
            'completed' => 'اكتمل الطلب وفق سياسة الخدمة. يمكنك الرجوع إلى سجل الوثيقة والاستلام.',
            default => 'تابع الطلب وأي متطلبات للمواعيد أو الرسوم من الإجراءات المرتبطة به.',
        };
    }
}
