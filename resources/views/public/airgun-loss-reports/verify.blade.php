@extends('layouts.public')
@section('title', 'التحقق من محضر بلاغ رخصة السلاح الهوائي')
@section('content')
<section class="section"><div class="container"><div class="card" style="padding:1.5rem">
    <h1>التحقق من بلاغ فقدان أو تلف رخصة سلاح هوائي — الأمن العام</h1>
    <div class="alert alert-info" role="status">هذا تحقق داخلي من محضر بلاغ صادر عبر المنصة التجريبية، وليس تحققًا حكوميًا رسميًا.</div>
    <p>حالة السجل: موجود في المنصة.</p>
    <p>حالة الصلاحية: {{ $report->expires_at->isPast() ? 'منتهي الصلاحية' : 'ساري المفعول' }}</p>
    <p>رقم المحضر: <span dir="ltr">{{ $report->report_number }}</span></p>
    <p>تاريخ القيد: {{ $report->issued_at->format('Y-m-d') }}</p>
    <p>تاريخ الانتهاء: {{ $report->expires_at->format('Y-m-d') }}</p>
    <p>لحماية الخصوصية، لا تعرض هذه الصفحة الاسم الكامل أو الرقم الوطني أو تفاصيل البلاغ.</p>
</div></div></section>
@endsection
