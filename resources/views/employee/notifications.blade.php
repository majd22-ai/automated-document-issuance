@extends('layouts.public')
@section('title', 'إشعارات الموظف')
@section('content')
<section class="section"><div class="container"><div class="ops-page-head"><h1>صندوق الإشعارات</h1><p class="ops-help">تحديثات حسابك والمعاملات المسندة إليك. يفتح كل إشعار الصفحة المسموحة لك حسب صلاحياتك الحالية.</p></div>@include('operations.messages')
<p>غير المقروءة: {{ $unread }} — تعرض الإشعارات من الأحدث إلى الأقدم.</p>
<form method="GET" style="max-width:360px;margin-block:1rem"><label for="staff-notification-filter">حالة الإشعارات</label><select class="form-control" name="read" id="staff-notification-filter"><option value="">كل الإشعارات</option><option value="unread" @selected(request('read')==='unread')>الإشعارات الجديدة</option><option value="read" @selected(request('read')==='read')>الإشعارات المقروءة</option></select><button class="btn btn-outline" type="submit">عرض</button></form>
<div class="ops-toolbar"><form method="POST" action="{{ route('employee.notifications.read-all') }}">@csrf<button class="btn btn-outline" type="submit" @disabled($unread === 0)>تعليم الإشعارات الحالية كمقروءة</button></form><a class="btn btn-outline" href="{{ route('employee.notifications.index') }}">جميع الإشعارات</a></div>
@forelse($notifications as $notification)
<article class="card ops-card ops-inbox-item {{ !$notification->read_at ? 'is-unread' : '' }}" style="padding:1.5rem;margin-block:1rem"><h2>{{ is_string($notification->data['title']??null) ? $notification->data['title'] : 'إشعار' }}</h2><p>{{ is_string($notification->data['body']??null) ? $notification->data['body'] : '' }}</p><div class="ops-inbox-meta"><span class="ops-status">{{ $notification->read_at ? 'مقروء' : 'جديد' }}</span><time datetime="{{ $notification->created_at->toAtomString() }}" dir="ltr">{{ $notification->created_at->format('Y-m-d H:i') }}</time>@if(is_string($notification->data['request_reference']??null))<span>مرجع الطلب: <bdi class="ops-inbox-reference">{{ $notification->data['request_reference'] }}</bdi></span>@endif</div>
<div class="ops-toolbar">
@php
    $notificationButton = match ($notification->data['kind'] ?? null) {
        'employee_permission' => 'عرض خدماتي وصلاحياتي',
        'employee_account' => 'عرض تحديث الحساب',
        'neighborhood_attestation' => 'فتح طلب المصادقة',
        'activation_request' => 'مراجعة طلب تفعيل المواطن',
        'activation_permission' => 'فتح طلبات التفعيل',
        'passport_submitted', 'passport_resubmitted' => 'عرض ملخص طلب الجواز',
        default => $notification->request_id ? (str_contains((string) ($notification->data['title'] ?? ''), 'بدل فاقد') || str_contains((string) ($notification->data['body'] ?? ''), 'بدل فاقد') ? 'تفاصيل' : 'تفاصيل الطلب') : 'تفاصيل',
    };
@endphp
<form method="POST" action="{{ route('employee.notifications.open', $notification->id) }}">@csrf<button class="btn btn-primary" type="submit">{{ $notificationButton }}</button></form>
@if(!$notification->read_at)<form method="POST" action="{{ route('employee.notifications.read', $notification->id) }}">@csrf<button class="btn btn-outline" type="submit">تعليم كمقروء</button></form>@endif</div></article>
@empty<div class="card ops-card ops-empty"><h2>صندوقك خالٍ من الإشعارات المطابقة</h2><p>ستظهر هنا العمليات الموجهة إلى حسابك أو طلباتك المسندة عند تسجيلها فعليًا.</p></div>@endforelse
{{ $notifications->links() }}
</div></section>
@if(!empty($lostApp))
    <dialog id="employee-lost-card-summary" aria-labelledby="emp-lost-card-summary-title" data-open-on-load data-dialog-query="lost_notice"
            style="width:min(36rem,calc(100vw - 2rem));max-height:calc(100dvh - 2rem);padding:1.5rem;border:1px solid #b5cbd2;border-radius:.75rem;margin:auto;">
        <h2 id="emp-lost-card-summary-title" style="margin-top:0;">ملخص طلب بدل فاقد أو تالف</h2>
        <dl style="display:grid;grid-template-columns:minmax(120px,auto) 1fr;gap:.5rem .85rem;margin-block:1rem;">
            <dt><strong>الرقم المرجعي</strong></dt><dd style="margin:0;"><bdi dir="ltr">{{ $lostApp->reference }}</bdi></dd>
            <dt><strong>اسم مقدم الطلب</strong></dt><dd style="margin:0;">{{ $lostApp->request_data['applicant_name'] ?? $lostCase?->holder_name ?? $lostApp->citizen?->name ?? '—' }}</dd>
            <dt><strong>الرقم الوطني</strong></dt><dd style="margin:0;"><bdi dir="ltr">{{ $lostApp->request_data['national_id'] ?? $lostCase?->national_id ?? '—' }}</bdi></dd>
            <dt><strong>نوع الطلب</strong></dt><dd style="margin:0;">{{ $lostApp->service?->name ?? 'بدل فاقد أو تالف البطاقة الشخصية' }}</dd>
            <dt><strong>رقم بلاغ الشرطة</strong></dt><dd style="margin:0;"><bdi dir="ltr">{{ $lostApp->request_data['police_reference'] ?? $lostApp->request_data['loss_reference'] ?? $lostCase?->reference ?? '—' }}</bdi></dd>
            <dt><strong>رقم إعلان الصحيفة</strong></dt><dd style="margin:0;"><bdi dir="ltr">{{ $lostApp->request_data['notice_reference'] ?? '—' }}</bdi></dd>
            <dt><strong>تاريخ التقديم</strong></dt><dd style="margin:0;"><bdi dir="ltr">{{ $lostApp->submitted_at?->format('Y-m-d H:i') ?? $lostApp->created_at?->format('Y-m-d H:i') ?? '—' }}</bdi></dd>
            <dt><strong>الحالة</strong></dt><dd style="margin:0;"><span class="ops-status">{{ $lostApp->statusLabel() }}</span></dd>
        </dl>
        <div class="ops-toolbar" style="display:flex;gap:.5rem;flex-wrap:wrap;">
            <a class="btn btn-primary" href="{{ route('employee.applications.review', $lostApp->id) }}">بدء المراجعة</a>
            <a class="btn btn-outline" href="{{ route('employee.notifications.index') }}" autofocus>إغلاق</a>
        </div>
    </dialog>
@endif
@if(!empty($passportApp))
    <dialog id="employee-passport-summary" aria-labelledby="emp-passport-summary-title"
            style="width:min(36rem,calc(100vw - 2rem));max-height:calc(100dvh - 2rem);padding:1.5rem;border:1px solid #b5cbd2;border-radius:.75rem;margin:auto;">
        <h2 id="emp-passport-summary-title" style="margin-top:0;">ملخص طلب إصدار جواز سفر</h2>
        <dl style="display:grid;grid-template-columns:minmax(110px,auto) 1fr;gap:.45rem .85rem;margin-block:1rem;">
            <dt><strong>رقم الطلب</strong></dt><dd style="margin:0;"><bdi>{{ $passportApp->application_number }}</bdi></dd>
            <dt><strong>اسم صاحب الجواز</strong></dt><dd style="margin:0;">{{ $passportApp->holderName() }}</dd>
            <dt><strong>نوع الطلب</strong></dt><dd style="margin:0;">{{ \App\Models\PassportApplication::HOLDER_TYPES[$passportApp->passport_holder_type] ?? $passportApp->passport_holder_type }}</dd>
            <dt><strong>تاريخ التقديم</strong></dt><dd style="margin:0;"><bdi>{{ $passportApp->submitted_at?->format('Y-m-d H:i') ?? '—' }}</bdi></dd>
            <dt><strong>المحافظة</strong></dt><dd style="margin:0;">{{ $passportApp->governorate?->name ?? '—' }}</dd>
            <dt><strong>اسم المكتب</strong></dt><dd style="margin:0;">{{ $passportApp->office?->name ?? '—' }}</dd>
            <dt><strong>حالة الطلب</strong></dt><dd style="margin:0;"><span class="ops-status">{{ $passportApp->statusLabel() }}</span></dd>
        </dl>
        <div class="ops-toolbar" style="display:flex;gap:.5rem;flex-wrap:wrap;">
            <a class="btn btn-outline" href="{{ route('employee.passport.show', $passportApp) }}">عرض التفاصيل</a>
            <a class="btn btn-primary" href="{{ route('employee.passport.show', $passportApp) }}#review">مراجعة الطلب</a>
            <a class="btn btn-outline" href="{{ route('employee.notifications.index') }}" autofocus>إغلاق</a>
        </div>
    </dialog>
    <script>
        const empPassportModal = document.getElementById('employee-passport-summary');
        if (empPassportModal) {
            empPassportModal.showModal();
            empPassportModal.addEventListener('close', () => {
                const url = new URL(location.href);
                url.searchParams.delete('passport_notice');
                history.replaceState(history.state, '', url);
            });
        }
    </script>
@endif
@endsection
