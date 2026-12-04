@extends('layouts.public')
@section('title', 'الإشعارات - منصة الإصدار الآلي')
@section('content')
<section class="section"><div class="container"><h1>إشعاراتي</h1>@include('operations.messages')<p>غير المقروءة: {{ $unread }}</p>
<form method="GET"><label for="notification-read-filter">حالة القراءة</label><select class="form-control" id="notification-read-filter" name="read"><option value="">كل الإشعارات</option><option value="unread" @selected(request('read')==='unread')>غير مقروءة</option><option value="read" @selected(request('read')==='read')>مقروءة</option></select><button class="btn btn-outline">تصفية</button></form>
<form method="POST" action="{{ route('citizen.notifications.read-all') }}">@csrf<button class="btn btn-outline">تعليم الكل كمقروء</button></form>
@forelse($notifications as $notification)<article class="card" style="padding:1.5rem;margin-block:1rem"><h2>{{ is_string($notification->data['title']??null)?$notification->data['title']:'إشعار في حسابك' }}</h2><p>{{ $notification->read_at?'مقروء':'جديد' }} — {{ $notification->created_at->format('Y-m-d H:i') }}</p><p>{{ is_string($notification->data['body']??null)?$notification->data['body']:'' }}</p>
<div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;">
@if($notification->request_id && !$firstIssueRequestIds->has($notification->request_id) && !$notification->document_id && !isset($notification->data['passport_application_id']) && !in_array($notification->data['kind'] ?? null, ['renewal_paid','renewal_invoice'], true))
    {{-- فتح التفاصيل يفتح مباشرة النافذة المنبثقة المدمجة الشاملة --}}
    <button type="button" class="btn btn-primary" data-open-payment-modal="{{ $notification->request_id }}">فتح التفاصيل</button>
@elseif($notification->request_id || $notification->document_id || isset($notification->data['identity_form_id']) || in_array($notification->data['kind']??'', ['account_status','employee_account','employee_permission','attachment_update'], true))
    <form method="POST" action="{{ route('citizen.notifications.open',$notification->id) }}" style="display:inline">@csrf<button class="btn btn-primary">فتح التفاصيل</button></form>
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
    <dialog id="identity-visit-details" aria-labelledby="identity-visit-title"
            style="width:min(38rem,calc(100vw - 2rem));max-height:calc(100dvh - 2rem);padding:1.5rem;border:1px solid #b5cbd2;border-radius:.65rem">
        <h2 id="identity-visit-title">{{ \App\Services\DocumentRenewal::applies($visitApplication) ? 'موعد استلام الوثيقة المجددة' : 'موعد الحضور لاستكمال إصدار البطاقة' }}</h2>
        <p>مرجع الطلب <bdi>{{ $visitApplication->reference }}</bdi></p>
        @if($visit)
            <dl>
                <dt>تاريخ ووقت الحضور</dt><dd><bdi>{{ $visit->starts_at->setTimezone(config('operations.timezone'))->format('Y-m-d H:i') }}</bdi></dd>
                <dt>مركز الحضور</dt><dd>{{ $visit->center }}</dd>
            </dl>
            @if(\App\Services\DocumentRenewal::applies($visitApplication))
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
    <script>
        const identityVisit = document.getElementById('identity-visit-details');
        identityVisit.showModal();
        identityVisit.addEventListener('close', () => {
            const url = new URL(location.href);
            url.searchParams.delete('visit');
            history.replaceState(history.state, '', url);
        });
    </script>
@endif
@endsection
