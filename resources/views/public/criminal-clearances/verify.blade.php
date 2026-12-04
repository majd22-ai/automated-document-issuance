@extends('layouts.public')
@section('title', 'التحقق من شهادة خلو السوابق')
@section('content')
<section class="section"><div class="container"><div class="card" style="padding:1.5rem">
    <h1>التحقق من شهادة خلو السوابق — الأمن العام</h1>
    <div class="alert alert-info" role="status">هذا تحقق داخلي من شهادة خلو سوابق صادرة عبر المنصة التجريبية، وليس تحققًا حكوميًا رسميًا.</div>
    <p>حالة السجل: موجود في المنصة.</p>
    <p>حالة الصلاحية: {{ $clearance->expires_at->isPast() ? 'منتهية الصلاحية' : 'سارية المفعول' }}</p>
    <p>رقم الشهادة: <span dir="ltr">{{ $clearance->certificate_number }}</span></p>
    <p>تاريخ الإصدار: {{ $clearance->issued_at->format('Y-m-d') }}</p>
    <p>تاريخ الانتهاء: {{ $clearance->expires_at->format('Y-m-d') }}</p>
    <p>لحماية الخصوصية، لا تعرض هذه الصفحة الاسم الكامل أو الرقم الوطني أو العنوان.</p>
</div></div></section>
@endsection
