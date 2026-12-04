@extends('layouts.public')
@section('title', 'التحقق من الإفادة الأمنية')
@section('content')
<section class="section"><div class="container"><div class="card" style="padding:1.5rem">
    <h1>التحقق من الإفادة الأمنية — الأمن العام</h1>
    <div class="alert alert-info" role="status">هذا تحقق داخلي من إفادة أمنية صادرة عبر المنصة التجريبية، وليس تحققًا حكوميًا رسميًا.</div>
    <p>حالة السجل: موجود في المنصة.</p>
    <p>حالة الصلاحية: {{ $statement->expires_at->isPast() ? 'منتهية الصلاحية' : 'سارية المفعول' }}</p>
    <p>رقم الإفادة: <span dir="ltr">{{ $statement->statement_number }}</span></p>
    <p>تاريخ الإصدار: {{ $statement->issued_at->format('Y-m-d') }}</p>
    <p>تاريخ الانتهاء: {{ $statement->expires_at->format('Y-m-d') }}</p>
    <p>لحماية الخصوصية، لا تعرض هذه الصفحة الاسم الكامل أو الرقم الوطني أو تفاصيل الإفادة.</p>
</div></div></section>
@endsection
