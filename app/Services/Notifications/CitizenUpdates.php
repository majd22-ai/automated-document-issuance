<?php

namespace App\Services\Notifications;

use App\Models\CitizenAccountConfirmation;
use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\DocumentEvent;
use App\Models\RequestCharge;
use App\Models\ReviewDecision;
use App\Models\User;
use App\Notifications\CitizenActivity;
use App\Services\DocumentRenewal;
use App\Services\Identity\IdentityJourney;
use App\Services\LostCardWorkflow;
use Illuminate\Support\Str;

class CitizenUpdates
{
    public function accountConfirmation(User $citizen, CitizenAccountConfirmation $record): void
    {
        $this->notify($citizen, 'account-confirmation:'.$record->id, 'account_status', $record->result === 'conflict' ? 'حسابك يحتاج إلى مراجعة' : 'تحديث حالة حسابك',
            $record->result === 'conflict' ? 'تحتاج بيانات ربط الهوية إلى مراجعة لدى الجهة المختصة. لم تُدمج حسابات ولم تعتمد الهوية.' : 'تم تفعيل حسابك إلى منصة الإصدار الآلي بنجاح. '.$citizen->accountStatusLabel().'. راجع صفحة حالة الحساب.', $record->citizen_service_request_id);
    }

    public function notify(User $citizen, string $key, string $kind, string $title, string $body, ?int $request = null, ?int $document = null, bool $email = false): void
    {
        if (! $citizen->is_active || $citizen->role !== 'citizen') {
            return;
        }
        $payload = ['kind' => $kind, 'title' => $title, 'body' => Str::limit($body, 600), 'occurred_at' => now()->toIso8601String()];
        if ($request !== null) {
            $payload['request_reference'] = CitizenServiceRequest::whereKey($request)->value('reference');
        }
        $citizen->notifyNow(new CitizenActivity($key, $payload, $request, $document, $email));
    }

    public function submitted(CitizenServiceRequest $request): void
    {
        $hasFee = ($request->service_fee && (float) $request->service_fee > 0);
        $firstIssue = $request->service_code === 'identity-first-issue';
        $identityRenewal = $request->service_code === 'identity-renewal';
        $body = $identityRenewal
            ? 'استلمنا طلب تجديد البطاقة. سيُراجع الموظف الطلب ويحدد الموعد، ثم تصلك تعليمات السداد.'
            : ($firstIssue
            ? 'تم تقديم طلب إصدار البطاقة الشخصية. سيصلك إشعار بعد مراجعة الطلب وتحديد الموعد يتضمن تعليمات دفع الرسوم.'
            : ($hasFee
            ? 'تم تقديم طلبك بنجاح. يرجى دفع رسوم الخدمة لإتمام عملية الإصدار ومتابعة الإجراءات.'
            : 'تم تقديم طلبك بنجاح، وحُفظ وهو بانتظار المراجعة. تابع مراحله من تفاصيل الطلب.'));

        $this->notify($request->citizen, 'request:'.$request->id.':submitted', 'submitted', 'تم تقديم طلبك', $body, $request->id, email: true);
        if (! $firstIssue && ($request->service_snapshot['workflow_rules']['appointment']['required'] ?? false)) {
            $this->notify($request->citizen, 'request:'.$request->id.':appointment', 'appointment_required', 'راجع موعد الخدمة', 'تتطلب خدمتك موعدًا بالحالة المحددة. راجع المواعيد ومتطلبات الطلب.', $request->id);
        }
    }

    public function review(ReviewDecision $decision): void
    {
        if ($decision->action === 'accept' && in_array($decision->application->service_code, ['identity-first-issue', 'identity-renewal'], true)
            && IdentityJourney::applies($decision->application)) {
            return;
        }
        if ($decision->action === 'accept' && $decision->application->service_code === 'identity-lost'
            && ! IdentityJourney::applies($decision->application)) {
            return;
        }
        if ($decision->action === 'accept' && $decision->application->service_code === 'birth-certificate-first-issue') {
            return;
        }
        $titles = ['start' => 'بدأت مراجعة طلبك', 'return' => 'طلبك يحتاج إلى استكمال', 'resubmit' => 'أعيد تقديم طلبك', 'accept' => 'تم قبول طلبك بعد المراجعة', 'reject' => 'تم رفض طلبك', 'approve' => 'تم اعتماد طلبك', 'completed' => 'اكتمل طلبك'];
        if (! isset($titles[$decision->action])) {
            return;
        }
        $body = match ($decision->action) {
            'return','reject' => $decision->public_reason ?: 'راجع تفاصيل الطلب لمعرفة الإجراء المطلوب.', 'approve' => 'اعتمد الطلب تمهيدًا للإصدار. الاعتماد وحده لا يعني صدور وثيقة.', 'completed' => 'استوفى الطلب شروط الإكمال المسجلة.', default => 'توجد مرحلة جديدة مسجلة في طلبك. راجع التفاصيل.'
        };
        $this->notify($decision->application->citizen, 'review:'.$decision->id, $decision->action, $titles[$decision->action], $body, $decision->citizen_service_request_id, email: in_array($decision->action, ['return', 'reject'], true));
    }

    public function document(DocumentEvent $event): void
    {
        $document = $event->document;
        $kind = $event->action;
        if ($kind === 'issued') {
            $renewal = $document->application && DocumentRenewal::applies($document->application);
            $title = 'صدرت وثيقتك داخل المنصة';
            $body = 'أنشئ سجل الوثيقة. راجع تفاصيلها وطريقة استلامها؛ لا يمثل ذلك اعتمادًا حكوميًا.';
            if ($renewal) {
                $title = 'الوثيقة المجددة جاهزة للاستلام';
                $body = 'احضر شخصيًا إلى مركز الاستلام في الموعد المؤكد. يمكنك تنزيل نسخة PDF من تفاصيل الوثيقة.';
            }
            if ($document->holder_snapshot['replacement'] ?? false) {
                $title = 'بطاقة بدل الفاقد جاهزة للتسليم';
                $body = 'احضر شخصيًا للاستلام من '.LostCardWorkflow::CENTER.'.';
            }
            if ($document->application?->service_code === 'identity-first-issue' && isset($document->holder_snapshot['identity_card_photo'])) {
                $kind = 'identity_first_issue_issued';
                $title = 'تم إصدار بطاقتك بنجاح';
                $body = 'تم إصدار بطاقتك الشخصية التجريبية. افتح التفاصيل لتنزيل نسخة PDF.';
            }
        } elseif (in_array($kind, ['delivery_selected', 'delivery_status'], true)) {
            $kind = 'delivery_'.$event->to_status;
            $titles = ['delivery_ready' => 'وثيقتك جاهزة للاستلام أو التجهيز', 'delivery_preparing' => 'يجري تجهيز وثيقتك', 'delivery_out_for_delivery' => 'بدأ توصيل وثيقتك', 'delivery_delivered' => 'تم تسجيل تسليم وثيقتك', 'delivery_failed' => 'تعذر تسليم وثيقتك', 'delivery_returned' => 'أعيدت وثيقتك إلى جهة الإصدار'];
            if (! isset($titles[$kind])) {
                return;
            } $title = $titles[$kind];
            $body = 'راجع تفاصيل الوثيقة وتعليمات الاستلام. التوصيل مسجل داخليًا في المنصة.';
            if ($kind === 'delivery_delivered' && ($document->holder_snapshot['replacement'] ?? false)) {
                $title = 'تم تسليم بطاقة بدل الفاقد';
                $body = 'سُجل استلامك للبطاقة من مركز الأحوال المدنية في صنعاء.';
            }
            if ($kind === 'delivery_delivered' && $document->application?->service_code === 'identity-first-issue') {
                $title = 'تم إصدار وتسليم بطاقتك بنجاح';
                $body = 'تم توثيق استلام بطاقتك الشخصية في المنصة. يمكنك مراجعة تفاصيل الوثيقة من حسابك.';
            }
        } else {
            return;
        }
        $this->notify($document->citizen, 'document-event:'.$event->id, $kind, $title, $body, $document->citizen_service_request_id, $document->id, $event->action === 'issued');
    }

    public function charge(RequestCharge $charge): void
    {
        if ($charge->status === 'due') {
            $request = $charge->application;
            $this->notify($request->citizen, 'charge:'.$charge->id, 'payment_due', 'رسوم الخدمة مستحقة', 'يوجد التزام مالي مرتبط بطلبك. راجع صفحة الرسوم والإجراءات المطلوبة.', $request->id);
        }
    }

    public function expiry(CitizenDocument $document, int $days, int|string $threshold): void
    {
        $expired = $days < 0;
        $date = $document->expires_at->toDateString();
        $this->notify($document->citizen, 'expiry:'.$document->id.':'.$date.':'.$threshold, $expired ? 'document_expired' : 'document_expiring', $expired ? 'انتهت صلاحية وثيقتك' : 'اقترب انتهاء صلاحية وثيقتك',
            $document->document_type.' — تاريخ الانتهاء '.$date.($expired ? '' : ('؛ المتبقي '.$days.' يومًا')).'. راجع متطلبات التجديد؛ لم ينفذ تجديد تلقائيًا.', $document->citizen_service_request_id, $document->id, true);
    }
}
