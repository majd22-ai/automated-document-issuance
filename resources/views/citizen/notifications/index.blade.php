@extends('layouts.public')
@section('title', 'الإشعارات - منصة الإصدار الآلي')
@php
    $activationErrorFields = ['selfie', 'camera_acknowledged', 'name', 'birth_date', 'birth_place', 'father_name', 'mother_name', 'father_national_id', 'mother_national_id', 'family_reference', 'additional_information', 'national_id', 'phone', 'phone_change_confirmed', 'otp', 'document_kind', 'no_physical_card', 'front', 'back', 'selfie_capture_acknowledged', 'declaration'];
    $hasAccountStatusModal = ($citizen?->role === 'citizen') && (
        $notifications->getCollection()->contains(fn ($n) => ($n->data['kind'] ?? null) === 'account_status' && ! $n->request_id && ! $n->document_id && ! isset($n->data['identity_form_id']) && ! isset($n->data['passport_application_id']))
        || session('open_activation_modal')
        || $errors->hasAny($activationErrorFields)
    );
@endphp
@if($hasAccountStatusModal)
    @if($isLocalMockActivation)
        @push('styles')<link rel="stylesheet" href="{{ asset('css/account-activation.css') }}?v={{ filemtime(public_path('css/account-activation.css')) }}">@endpush
        @push('scripts')<script src="{{ asset('js/linked-registration.js') }}?v={{ filemtime(public_path('js/linked-registration.js')) }}" defer></script>@endpush
    @else
        @push('scripts')<script src="{{ asset('js/remote-activation.js') }}?v={{ filemtime(public_path('js/remote-activation.js')) }}" defer></script>@endpush
    @endif
@endif
@section('content')
<section class="section"><div class="gov-container"><h1>إشعاراتي</h1>@include('operations.messages')<p>غير المقروءة: {{ $unread }}</p>
<div class="ops-toolbar" style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;margin-block:16px;">
  <form method="GET" style="display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;">
    <div>
      <label for="notification-read-filter" style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">حالة القراءة</label>
      <select class="form-control" id="notification-read-filter" name="read" style="min-width:180px;">
        <option value="">كل الإشعارات</option>
        <option value="unread" @selected(request('read')==='unread')>غير مقروءة</option>
        <option value="read" @selected(request('read')==='read')>مقروءة</option>
      </select>
    </div>
    <button class="btn btn-outline">تصفية</button>
  </form>
  <form method="POST" action="{{ route('citizen.notifications.read-all') }}">@csrf<button class="btn btn-outline">تعليم الكل كمقروء</button></form>
</div>
@forelse($notifications as $notification)<article class="card" style="padding:1.5rem;margin-block:1rem"><h2>{{ is_string($notification->data['title']??null)?$notification->data['title']:'إشعار في حسابك' }}</h2><p>{{ $notification->read_at?'مقروء':'جديد' }} — {{ $notification->created_at->format('Y-m-d H:i') }}</p><p>{{ is_string($notification->data['body']??null)?$notification->data['body']:'' }}</p>
<div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;">
@if($notification->request_id && !$firstIssueRequestIds->has($notification->request_id) && !$notification->document_id && !isset($notification->data['passport_application_id']) && !in_array($notification->data['kind'] ?? null, ['renewal_paid', 'submitted'], true))
    {{-- فتح التفاصيل أو استكمال الدفع يفتح مباشرة النافذة المنبثقة المدمجة الشاملة --}}
    <button type="button" class="btn btn-primary" data-open-payment-modal="{{ $notification->request_id }}">{{ ($notification->data['kind'] ?? null) === 'renewal_invoice' ? 'استكمال الدفع' : (($notification->data['kind'] ?? null) === 'lost_card_invoice' ? 'تفاصيل' : 'فتح التفاصيل') }}</button>
@elseif(($notification->data['kind'] ?? null) === 'lost_card_issued' && $notification->document_id)
    <a class="btn btn-primary" href="{{ route('citizen.notifications.index', ['card' => $notification->id]) }}">تفاصيل</a>
@elseif(($notification->data['kind'] ?? null) === 'account_status' && !$notification->request_id && !$notification->document_id && !isset($notification->data['identity_form_id']) && !isset($notification->data['passport_application_id']) && $citizen?->role === 'citizen')
    <button type="button" class="btn btn-primary" data-open-dialog="account-activation-modal">فتح التفاصيل</button>
@elseif($notification->request_id || $notification->document_id || isset($notification->data['identity_form_id']) || in_array($notification->data['kind']??'', ['account_status','employee_account','employee_permission','attachment_update'], true))
    <form method="POST" action="{{ route('citizen.notifications.open',$notification->id) }}" style="display:inline">@csrf<button class="btn btn-primary">{{ match ($notification->data['kind'] ?? null) {
        'renewal_paid' => 'تفاصيل',
        default => 'فتح التفاصيل',
    } }}</button></form>
@endif
@if(!$notification->read_at)<form method="POST" action="{{ route('citizen.notifications.read',$notification->id) }}" style="display:inline">@csrf<button class="btn btn-outline">تعليم كمقروء</button></form>@endif
</div>
</article>@empty<p>لا توجد إشعارات مطابقة في حسابك.</p>@endforelse{{ $notifications->links() }}</div></section>
@if($issuedCard)
    @php($isLostCardDoc = (bool) ($issuedCard->holder_snapshot['replacement'] ?? false))
    <dialog id="issued-identity-card" aria-labelledby="issued-identity-title" data-open-on-load data-dialog-query="card"
            style="width:min(36rem,calc(100vw - 2rem));max-height:calc(100dvh - 2rem);padding:1.5rem;border:1px solid #b5cbd2;border-radius:.75rem;margin:auto;">
        <h2 id="issued-identity-title" style="margin-top:0;">{{ $isLostCardDoc ? 'تم إصدار بطاقة بدل فاقد بنجاح' : 'تم إصدار بطاقتك بنجاح' }}</h2>
        <dl style="display:grid;grid-template-columns:minmax(120px,auto) 1fr;gap:.45rem .85rem;margin-block:1rem;">
            <dt><strong>رقم البطاقة</strong></dt><dd style="margin:0;"><bdi dir="ltr">{{ $issuedCard->document_number }}</bdi></dd>
            <dt><strong>الاسم</strong></dt><dd style="margin:0;">{{ $issuedCard->holder_snapshot['full_name'] ?? auth()->user()->name }}</dd>
            <dt><strong>تاريخ الإصدار</strong></dt><dd style="margin:0;"><bdi dir="ltr">{{ $issuedCard->issued_at }}</bdi></dd>
            <dt><strong>تاريخ الانتهاء</strong></dt><dd style="margin:0;"><bdi dir="ltr">{{ $issuedCard->expires_at }}</bdi></dd>
            @if(!empty($issuedCardVisit))
                <dt><strong>موعد التسليم</strong></dt><dd style="margin:0;"><bdi dir="ltr">{{ $issuedCardVisit->starts_at->setTimezone(config('operations.timezone'))->format('Y-m-d H:i') }}</bdi> — {{ $issuedCardVisit->center }}</dd>
            @elseif($isLostCardDoc)
                <dt><strong>مركز التسليم</strong></dt><dd style="margin:0;">{{ \App\Services\LostCardWorkflow::CENTER }}</dd>
            @endif
        </dl>
        <div class="ops-toolbar" style="display:flex;gap:.5rem;flex-wrap:wrap;">
            <a class="btn btn-primary" href="{{ route('citizen.documents.identity-card.pdf', $issuedCard) }}" target="_blank" rel="noopener">عرض الوثيقة الإلكترونية</a>
            <a class="btn btn-outline" href="{{ route('citizen.notifications.index') }}" autofocus>إغلاق</a>
        </div>
    </dialog>
@endif
@if($visitApplication)
    @php($identityRenewal = in_array($visitApplication->service_code, ['identity-renewal', 'identity-lost'], true))
    @php($isLostReplacementVisit = $visitApplication->service_code === 'identity-lost')
    @php($documentRenewal = \App\Services\DocumentRenewal::applies($visitApplication))
    <dialog id="identity-visit-details" aria-labelledby="identity-visit-title" data-open-on-load data-dialog-query="visit"
            style="width:min(38rem,calc(100vw - 2rem));max-height:calc(100dvh - 2rem);padding:1.5rem;border:1px solid #b5cbd2;border-radius:.75rem;margin:auto;">
        <h2 id="identity-visit-title" style="margin-top:0;">{{ $isLostReplacementVisit ? 'موعد استلام البطاقة الشخصية (بدل فاقد)' : ($identityRenewal || $documentRenewal ? 'موعد استلام الوثيقة المجددة' : 'موعد الحضور لاستكمال إصدار البطاقة') }}</h2>
        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:.85rem 1rem;margin-bottom:1rem;">
            <dl style="display:grid;grid-template-columns:minmax(120px,auto) 1fr;gap:.4rem .85rem;margin:0;">
                <dt><strong>مرجع الطلب</strong></dt><dd style="margin:0;"><bdi>{{ $visitApplication->reference }}</bdi></dd>
                <dt><strong>نوع الخدمة</strong></dt><dd style="margin:0;">{{ $visitApplication->service?->name ?? ($isLostReplacementVisit ? 'بدل فاقد البطاقة الشخصية' : ($identityRenewal ? 'تجديد البطاقة الشخصية' : 'وثيقة رسمية')) }}</dd>
                @if($identityRenewal || $documentRenewal)
                    <dt><strong>اسم مقدم الطلب</strong></dt><dd style="margin:0;">{{ $visitApplication->identityCardForm?->data['applicant_name'] ?? $visitApplication->citizen?->name ?? auth()->user()->name }}</dd>
                    <dt><strong>حالة الطلب</strong></dt><dd style="margin:0;">{{ $visitApplication->statusLabel() }}</dd>
                    <dt><strong>حالة الدفع</strong></dt><dd style="margin:0;">السداد مؤكد</dd>
                @endif
            </dl>
        </div>
        @if($visit)
            <div style="background:#f0fdf4;border:1px solid #86efac;border-radius:8px;padding:.85rem 1rem;margin-bottom:1rem;">
                <h3 style="margin:0 0 .5rem 0;font-size:.98rem;color:#166534;">الموعد المحدد من الموظف</h3>
                <dl style="display:grid;grid-template-columns:minmax(130px,auto) 1fr;gap:.4rem .85rem;margin:0;">
                    <dt><strong>{{ $identityRenewal || $documentRenewal ? 'تاريخ ووقت الاستلام' : 'تاريخ ووقت الحضور' }}</strong></dt><dd style="margin:0;"><bdi>{{ $visit->starts_at->setTimezone(config('operations.timezone'))->format('Y-m-d H:i') }}</bdi></dd>
                    <dt><strong>{{ $identityRenewal || $documentRenewal ? 'مركز الاستلام والموقع المسجل' : 'مركز الحضور' }}</strong></dt><dd style="margin:0;">{{ $visit->center }}</dd>
                </dl>
            </div>
            @if($identityRenewal)
            <div style="background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;padding:.85rem 1rem;margin-bottom:1rem;">
                <strong>خطوات استلام الوثيقة:</strong>
                <ol style="margin:.5rem 0 0 0;padding-inline-start:1.3rem;line-height:1.85;">
                    <li>حمّل النموذج الإلكتروني لاستلام البطاقة من الزر أدناه واحتفظ بنسخة منه.</li>
                    <li>تابع إشعار جاهزية البطاقة قبل التوجه إلى المركز.</li>
                    <li>احضر شخصيًا في التاريخ والوقت المحددين إلى مركز الاستلام الموضح أعلاه.</li>
                    <li>{{ $isLostReplacementVisit ? 'أحضر رقم بلاغ الفقدان ومرجع الطلب والنموذج الإلكتروني لاستلام البطاقة البديلة.' : 'أحضر البطاقة الشخصية السابقة ومرجع الطلب والنموذج الإلكتروني لتسليمها واستلام البطاقة المجددة.' }}</li>
                </ol>
            </div>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;">
                <a class="btn btn-primary" href="{{ route('citizen.identity-renewal.pickup-form', $visitApplication->identityCardForm) }}" target="_blank" rel="noopener">استلام النموذج الإلكتروني</a>
                <a class="btn btn-outline" href="{{ route('citizen.notifications.index') }}" autofocus>إغلاق</a>
            </div>
            @elseif($documentRenewal)
            <div style="background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;padding:.85rem 1rem;margin-bottom:1rem;">
                <strong>خطوات استلام الوثيقة:</strong>
                <ol style="margin:.5rem 0 0 0;padding-inline-start:1.3rem;line-height:1.85;">
                    <li>تابع إشعار جاهزية الوثيقة في حسابك.</li>
                    <li>احضر شخصيًا إلى مركز الاستلام في التاريخ والوقت المحددين أعلاه.</li>
                    <li>أحضر الوثيقة السابقة ومرجع الطلب وإشعار السداد لاستكمال التسليم.</li>
                </ol>
            </div>
            <a class="btn btn-outline" href="{{ route('citizen.notifications.index') }}" autofocus>إغلاق</a>
            @else
            <ol>
                <li>راجع مصلحة الأحوال المدنية في الموعد المحدد وأحضر أصول الوثائق.</li>
                <li>أجرِ فحص الدم داخل المصلحة وسلّم النتيجة إلى الموظف المختص.</li>
                <li>سجّل بصمات الأصابع والوجه على أجهزة الأحوال المدنية.</li>
                <li>استلم بطاقتك بعد اعتمادها وإصدارها، ثم غادر المركز.</li>
            </ol>
            <a class="btn btn-outline" href="{{ route('citizen.notifications.index') }}" autofocus>إغلاق</a>
            @endif
        @else
            <p>بانتظار تحديد موعد الحضور. تابع إشعاراتك للحصول على الموعد.</p>
            <a class="btn btn-outline" href="{{ route('citizen.notifications.index') }}" autofocus>إغلاق</a>
        @endif
    </dialog>
@endif
@if(!empty($passportVisit))
    <dialog id="passport-visit-details" aria-labelledby="passport-visit-title"
            style="width:min(38rem,calc(100vw - 2rem));max-height:calc(100dvh - 2rem);padding:1.5rem;border:1px solid #b5cbd2;border-radius:.75rem;margin:auto;">
        <h2 id="passport-visit-title" style="margin-top:0;">تأكيد موعد استلام جواز السفر</h2>
        <dl style="display:grid;grid-template-columns:minmax(120px,auto) 1fr;gap:.45rem .85rem;">
            <dt><strong>رقم الطلب</strong></dt><dd style="margin:0;"><bdi>{{ $passportVisit->application_number }}</bdi></dd>
            <dt><strong>اسم صاحب الجواز</strong></dt><dd style="margin:0;">{{ $passportVisit->holderName() }}</dd>
            <dt><strong>المحافظة</strong></dt><dd style="margin:0;">{{ $passportVisit->governorate?->name ?? '—' }}</dd>
            <dt><strong>اسم مكتب الجوازات</strong></dt><dd style="margin:0;">{{ $passportVisit->office?->name ?? '—' }}</dd>
            <dt><strong>حالة الدفع</strong></dt><dd style="margin:0;">{{ $passportVisit->payment_status === 'paid' ? 'مدفوعة ومؤكدة' : 'غير مدفوعة' }}</dd>
            @if($passportVisit->activeAppointment)
                <dt><strong>تاريخ الموعد</strong></dt><dd style="margin:0;"><bdi>{{ $passportVisit->activeAppointment->appointment_date->format('Y-m-d') }}</bdi></dd>
                <dt><strong>وقت الموعد</strong></dt><dd style="margin:0;"><bdi>{{ substr($passportVisit->activeAppointment->start_time, 0, 5) }} – {{ substr($passportVisit->activeAppointment->end_time, 0, 5) }}</bdi></dd>
            @endif
            <dt><strong>عنوان المكتب</strong></dt><dd style="margin:0;">{{ $passportVisit->office?->address ?? '—' }}</dd>
        </dl>
        <div style="margin-top:1rem;background:#f8fafc;padding:.85rem;border-radius:6px;">
            <strong>تعليمات الحضور والمستندات الواجب إحضارها:</strong>
            <ol style="margin-bottom:0;">
                <li>الحضور في اليوم والوقت المحددين إلى مكتب الجوازات المختار.</li>
                <li>إحضار أصل البطاقة الشخصية (وأصل شهادة الميلاد وإثبات الولاية للقاصر).</li>
                <li>إحضار رقم الطلب وإشعار تأكيد الدفع والموعد لاستكمال الاستلام.</li>
            </ol>
        </div>
        <div style="margin-top:1rem;display:flex;gap:.5rem;flex-wrap:wrap;">
            <a class="btn btn-primary" href="{{ route('citizen.passport.show', $passportVisit) }}">عرض تفاصيل الطلب</a>
            <a class="btn btn-outline" href="{{ route('citizen.notifications.index') }}" autofocus>إغلاق</a>
        </div>
    </dialog>
    <script>
        const passportVisitModal = document.getElementById('passport-visit-details');
        if (passportVisitModal) {
            passportVisitModal.showModal();
            passportVisitModal.addEventListener('close', () => {
                const url = new URL(location.href);
                url.searchParams.delete('passport_visit');
                history.replaceState(history.state, '', url);
            });
        }
    </script>
@endif
@if($hasAccountStatusModal)
    <dialog id="account-activation-modal" aria-labelledby="account-activation-modal-title"
            @if(session('open_activation_modal') || $errors->hasAny($activationErrorFields)) data-open-on-load @endif
            style="width:min(52rem,calc(100vw - 2rem));max-height:calc(100dvh - 2rem);margin:auto;padding:0;border:1px solid #b5cbd2;border-radius:.75rem;overflow:auto;">
        <div style="display:flex;justify-content:flex-end;align-items:center;padding:.75rem 1rem 0 1rem;background:#fff;">
            <form method="dialog" style="margin:0;"><button class="btn btn-outline" aria-label="إغلاق">×</button></form>
        </div>
        @if($isLocalMockActivation)
            <div class="account-activation" style="background:transparent;padding:0;" dir="rtl">
                <article class="card activation-card" style="margin:0;border:0;border-top:4px solid var(--primary-gold);box-shadow:none;border-radius:0;">
                    @include('citizen.partials.mock-activation-body', ['citizen' => $citizen, 'activationRequest' => $activationRequest, 'inModal' => true, 'titleId' => 'account-activation-modal-title'])
                </article>
            </div>
        @else
            <article class="card" style="padding:clamp(18px,4vw,36px);margin:0;border:0;box-shadow:none;" dir="rtl">
                @include('citizen.partials.account-status-body', ['citizen' => $citizen, 'activationRequest' => $activationRequest, 'inModal' => true, 'titleId' => 'account-activation-modal-title'])
            </article>
        @endif
    </dialog>
    <script>
        document.getElementById('account-activation-modal')?.addEventListener('close', event => {
            const modal = event.currentTarget;
            modal.querySelectorAll('video').forEach(video => {
                if (video.srcObject && typeof video.srcObject.getTracks === 'function') {
                    video.srcObject.getTracks().forEach(track => track.stop());
                    video.srcObject = null;
                }
                video.hidden = true;
            });
            modal.querySelectorAll('[data-live-actions]').forEach(el => { el.hidden = true; });
        });
    </script>
@endif
@endsection
