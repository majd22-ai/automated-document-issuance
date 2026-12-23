@extends('layouts.public')
@section('title', 'سند إثبات بلاغ فقدان بطاقة شخصية')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/lost-card-simulation.css') }}?v={{ filemtime(public_path('css/lost-card-simulation.css')) }}">
@endpush
@push('scripts')
<script src="{{ asset('js/lost-card-simulation.js') }}?v={{ filemtime(public_path('js/lost-card-simulation.js')) }}" defer></script>
@endpush
@section('content')
<section class="section sim-lost-page">
  <div class="container">
    @include('operations.messages')
    @include('simulations.lost-card._steps', ['currentStep' => 2])

    <article class="sim-card sim-no-print">
      <h1>تم تسجيل بلاغ فقدان البطاقة بنجاح في نظام المحاكاة</h1>
      <div class="sim-ref-box">
        <div class="sim-ref-box__label">رقم بلاغ فقدان البطاقة</div>
        <div class="sim-ref-box__value">{{ $report->report_number }}</div>
        <div class="sim-actions" style="justify-content:center;">
          <button type="button" class="btn btn-outline" data-sim-copy="{{ $report->report_number }}" data-sim-copy-msg="تم نسخ رقم البلاغ بنجاح" data-sim-copy-status="police-copy-status">نسخ رقم البلاغ</button>
          <a class="btn btn-outline" href="{{ route('simulation.lost-card.police.pdf', ['report' => $report, 'preview' => 1]) }}" target="_blank" rel="noopener">معاينة السند</a>
          <button type="button" class="btn btn-outline" data-sim-print>طباعة السند</button>
          <a class="btn btn-outline" href="{{ route('simulation.lost-card.police.pdf', $report) }}">تحميل السند PDF</a>
          <a class="btn btn-primary" href="{{ route('simulation.lost-card.publication.start', ['report' => $report->report_number]) }}">الانتقال إلى المرحلة الثانية: محاكاة نشر الإعلان</a>
        </div>
        <p id="police-copy-status" class="sim-copy-status" role="status" aria-live="polite"></p>
      </div>
    </article>

    <article class="sim-doc-sheet" aria-label="معاينة سند إثبات بلاغ فقدان بطاقة شخصية">
      <div class="sim-doc-watermark" aria-hidden="true">محاكاة – غير رسمي</div>
      <p><strong>الجمهورية اليمنية – نموذج محاكاة</strong> · وزارة الداخلية – بيئة محاكاة · إدارة أمن المحافظة – نموذج تجريبي</p>
      <h2>سند إثبات بلاغ فقدان بطاقة شخصية</h2>
      <p class="sim-lost-banner">نموذج محاكاة – غير رسمي – غير صالح للاستخدام لدى الجهات الحكومية</p>
      <dl class="sim-dl">
        <div><dt>الاسم الرباعي للمواطن</dt><dd>{{ $report->citizen_name }}</dd></div>
        <div><dt>الرقم الوطني</dt><dd dir="ltr">{{ $report->national_number ?: 'غير متوفر' }}</dd></div>
        <div><dt>مكان السكن</dt><dd>{{ $report->residence }}</dd></div>
        <div><dt>موضوع البلاغ</dt><dd>فقدان بطاقة شخصية</dd></div>
        <div><dt>تاريخ فقدان البطاقة</dt><dd dir="ltr">{{ $report->loss_date?->format('Y-m-d') }}</dd></div>
        <div><dt>مكان فقدان البطاقة</dt><dd>{{ $report->loss_location }}</dd></div>
        <div><dt>ظروف الفقدان</dt><dd>{{ $report->circumstancesLabel() }}</dd></div>
        <div><dt>اسم قسم الشرطة التجريبي</dt><dd>{{ $report->police_station_name }}</dd></div>
        <div><dt>تاريخ تقديم البلاغ</dt><dd dir="ltr">{{ $report->report_date?->format('Y-m-d H:i') }}</dd></div>
        <div><dt>رقم البلاغ</dt><dd dir="ltr"><strong>{{ $report->report_number }}</strong></dd></div>
        <div><dt>حالة البلاغ</dt><dd>{{ $report->statusLabel() }}</dd></div>
      </dl>
    </article>
  </div>
</section>
@endsection
