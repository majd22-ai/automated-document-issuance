@extends('layouts.public')
@section('title', 'التحقق من رخصة السلاح')
@section('content')
<section class="section"><div class="container"><div class="card" style="padding:1.5rem">
    <h1>التحقق من رخصة السلاح — الأمن العام</h1>
    <div class="alert alert-info" role="status">هذا تحقق داخلي من رخصة سلاح صادرة عبر المنصة التجريبية، وليس تحققًا حكوميًا رسميًا.</div>
    <p>حالة السجل: موجود في المنصة.</p>
    <p>حالة الصلاحية: {{ $license->expires_at->isPast() ? 'منتهية الصلاحية' : 'سارية المفعول' }}</p>
    <p>رقم الرخصة: <span dir="ltr">{{ $license->license_number }}</span></p>
    <p>تاريخ الإصدار: {{ $license->issued_at->format('Y-m-d') }}</p>
    <p>تاريخ الانتهاء: {{ $license->expires_at->format('Y-m-d') }}</p>
    <p>لحماية الخصوصية، لا تعرض هذه الصفحة الاسم الكامل أو الرقم الوطني أو بيانات السلاح.</p>
</div></div></section>
@endsection
