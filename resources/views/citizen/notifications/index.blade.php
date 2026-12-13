@extends('layouts.public')
@section('title', 'الإشعارات - منصة الإصدار الآلي')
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
@if($notification->request_id && !$firstIssueRequestIds->has($notification->request_id) && !$notification->document_id && !isset($notification->data['passport_application_id']) && !in_array($notification->data['kind'] ?? null, ['renewal_paid','renewal_invoice'], true))
    {{-- فتح التفاصيل يفتح مباشرة النافذة المنبثقة المدمجة الشاملة --}}
    <button type="button" class="btn btn-primary" data-open-payment-modal="{{ $notification->request_id }}">فتح التفاصيل</button>
@elseif($notification->request_id || $notification->document_id || isset($notification->data['identity_form_id']) || in_array($notification->data['kind']??'', ['account_status','employee_account','employee_permission','attachment_update'], true))
    <form method="POST" action="{{ route('citizen.notifications.open',$notification->id) }}" style="display:inline">@csrf<button class="btn btn-primary">{{ match ($notification->data['kind'] ?? null) {
        'renewal_invoice' => 'استكمال الدفع',
        'renewal_paid' => 'تفاصيل',
        default => 'فتح التفاصيل',
    } }}</button></form>
@endif
@if(!$notification->read_at)<form method="POST" action="{{ route('citizen.notifications.read',$notification->id) }}" style="display:inline">@csrf<button class="btn btn-outline">تعليم كمقروء</button></form>@endif
</div>
</article>@empty<p>لا توجد إشعارات مطابقة في حسابك.</p>@endforelse{{ $notifications->links() }}</div></section>
@if($issuedCard)
    <dialog id="issued-identity-card" aria-labelledby="issued-identity-title"
            style="width:min(32rem,calc(100vw - 2rem));padding:1.5rem;border:1px solid #b5cbd2;border-radius:.65rem">
        <h2 id="issued-identity-title">تم إصدار بطاقتك بنجاح</h2>
        <p>رقم البطاقة <bdi>{{ $issuedCard->document_number }}</bdi></p>
        <a class="btn btn-primary" href="{{ route('citizen.documents.identity-card.pdf', $issuedCard) }}">تنزيل البطاقة PDF</a>
        <a class="btn btn-outline" href="{{ route('citizen.notifications.index') }}" autofocus>إغلاق</a>
    </dialog>
    <script>
        const issuedIdentityCard = document.getElementById('issued-identity-card');
        issuedIdentityCard.showModal();
        issuedIdentityCard.addEventListener('close', () => {
            const url = new URL(location.href);
            url.searchParams.delete('card');
            history.replaceState(history.state, '', url);
        });
    </script>
@endif
@if($visitApplication)
    @php($identityRenewal = $visitApplication->service_code === 'identity-renewal')
    <dialog id="identity-visit-details" aria-labelledby="identity-visit-title" data-open-on-load data-dialog-query="visit"
            style="width:min(38rem,calc(100vw - 2rem));max-height:calc(100dvh - 2rem);padding:1.5rem;border:1px solid #b5cbd2;border-radius:.65rem">
        <h2 id="identity-visit-title">{{ $identityRenewal || \App\Services\DocumentRenewal::applies($visitApplication) ? 'موعد استلام الوثيقة المجددة' : 'موعد الحضور لاستكمال إصدار البطاقة' }}</h2>
        <p>مرجع الطلب <bdi>{{ $visitApplication->reference }}</bdi></p>
        @if($identityRenewal)
            <dl>
                <dt>نوع الوثيقة</dt><dd>البطاقة الشخصية</dd>
                <dt>حالة الطلب</dt><dd>{{ $visitApplication->statusLabel() }}</dd>
                <dt>حالة الدفع</dt><dd>السداد مؤكد</dd>
            </dl>
        @endif
        @if($visit)
            <dl>
                <dt>{{ $identityRenewal ? 'تاريخ ووقت الاستلام' : 'تاريخ ووقت الحضور' }}</dt><dd><bdi>{{ $visit->starts_at->setTimezone(config('operations.timezone'))->format('Y-m-d H:i') }}</bdi></dd>
                <dt>{{ $identityRenewal ? 'مركز الاستلام والموقع المسجل' : 'مركز الحضور' }}</dt><dd>{{ $visit->center }}</dd>
            </dl>
            @if($identityRenewal)
            <p>خصّص هذا الموعد لاستلام البطاقة. تابع إشعار جاهزيتها وأحضر البطاقة السابقة ومرجع الطلب عند الاستلام.</p>
            <a class="btn btn-primary" href="{{ route('citizen.identity-renewal.pickup-form', $visitApplication->identityCardForm) }}">استلام النموذج الإلكتروني</a>
            @elseif(\App\Services\DocumentRenewal::applies($visitApplication))
            <p>احضر شخصيًا في الموعد المحدد وأحضر الوثيقة السابقة ومرجع الطلب. تابع إشعار جاهزية الوثيقة.</p>
            @else
            <ol>
                <li>راجع مصلحة الأحوال المدنية في الموعد المحدد وأحضر أصول الوثائق.</li>
                <li>أجرِ فحص الدم داخل المصلحة وسلّم النتيجة إلى الموظف المختص.</li>
                <li>سجّل بصمات الأصابع والوجه على أجهزة الأحوال المدنية.</li>
                <li>استلم بطاقتك بعد اعتمادها وإصدارها، ثم غادر المركز.</li>
            </ol>
            @endif
        @else
            <p>بانتظار تحديد موعد الحضور. تابع إشعاراتك للحصول على الموعد.</p>
        @endif
        <a class="btn btn-outline" href="{{ route('citizen.notifications.index') }}" autofocus>إغلاق</a>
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
@endsection
