@extends('layouts.public')
@section('title', 'حافظة مستندات بدل فاقد PDF')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/lost-card-simulation.css') }}?v={{ filemtime(public_path('css/lost-card-simulation.css')) }}">
@endpush
@push('scripts')
<script src="{{ asset('js/lost-card-simulation.js') }}?v={{ filemtime(public_path('js/lost-card-simulation.js')) }}" defer></script>
@endpush
@section('content')
@php
  $report = $bundle->policeReport;
  $publication = $bundle->publicationRequest;
@endphp
<section class="section sim-lost-page">
  <div class="container">
    @include('operations.messages')
    @include('simulations.lost-card._steps', ['currentStep' => 5])

    <article class="sim-card sim-no-print">
      <h1>حافظة مستندات بدل فاقد الموحدة ({{ $bundle->bundle_number }})</h1>
      <p class="ops-help">تحتوي الحافظة على صفحتين A4 باللغة العربية: سند إثبات بلاغ فقدان البطاقة + إفادة محاكاة نشر الإعلان.</p>

      <div class="sim-grid-2">
        <div class="sim-ref-box">
          <div class="sim-ref-box__label">رقم بلاغ فقدان البطاقة</div>
          <div class="sim-ref-box__value">{{ $report->report_number }}</div>
          <button type="button" class="btn btn-outline" data-sim-copy="{{ $report->report_number }}" data-sim-copy-msg="تم نسخ رقم البلاغ بنجاح" data-sim-copy-status="bundle-copy-status">نسخ رقم البلاغ</button>
        </div>
        <div class="sim-ref-box">
          <div class="sim-ref-box__label">رقم قيد نشر الإعلان</div>
          <div class="sim-ref-box__value">{{ $publication->publication_register_number }}</div>
          <button type="button" class="btn btn-outline" data-sim-copy="{{ $publication->publication_register_number }}" data-sim-copy-msg="تم نسخ رقم قيد النشر بنجاح" data-sim-copy-status="bundle-copy-status">نسخ رقم قيد النشر</button>
        </div>
      </div>
      <p id="bundle-copy-status" class="sim-copy-status" role="status" aria-live="polite" style="text-align:center;"></p>

      <div class="sim-actions">
        <a class="btn btn-primary" href="{{ route('simulation.lost-card.bundle.pdf', $bundle) }}">تحميل ملف PDF الموحد</a>
        <a class="btn btn-outline" href="{{ route('simulation.lost-card.police.pdf', ['report' => $report, 'preview' => 1]) }}" target="_blank" rel="noopener">معاينة السند</a>
        <a class="btn btn-outline" href="{{ route('simulation.lost-card.publication.certificate', ['publication' => $publication, 'preview' => 1]) }}" target="_blank" rel="noopener">معاينة الإفادة</a>
        <button type="button" class="btn btn-outline" data-sim-print>طباعة الملف</button>
        <a class="btn btn-outline" href="{{ route('simulation.lost-card.publication.show', $publication) }}">العودة إلى إفادة النشر</a>
        <a class="btn btn-primary" href="{{ route('citizen.lost-cards.index') }}">الانتقال إلى خدمة بدل فاقد أو تالف</a>
      </div>
    </article>

    <article class="sim-doc-sheet">
      <div class="sim-doc-watermark" aria-hidden="true">محاكاة – غير رسمي</div>
      <h2>الصفحة الأولى: سند إثبات بلاغ فقدان البطاقة</h2>
      <dl class="sim-dl">
        <div><dt>الاسم الرباعي</dt><dd>{{ $report->citizen_name }}</dd></div>
        <div><dt>الرقم الوطني</dt><dd dir="ltr">{{ $report->national_number ?: 'غير متوفر' }}</dd></div>
        <div><dt>تاريخ الفقدان</dt><dd dir="ltr">{{ $report->loss_date?->format('Y-m-d') }}</dd></div>
        <div><dt>مكان الفقدان</dt><dd>{{ $report->loss_location }}</dd></div>
        <div><dt>قسم الشرطة التجريبي</dt><dd>{{ $report->police_station_name }}</dd></div>
        <div><dt>تاريخ البلاغ</dt><dd dir="ltr">{{ $report->report_date?->format('Y-m-d H:i') }}</dd></div>
      </dl>
      <div class="sim-ref-box">
        <div class="sim-ref-box__label">رقم بلاغ فقدان البطاقة</div>
        <div class="sim-ref-box__value">{{ $report->report_number }}</div>
      </div>
    </article>

    <article class="sim-doc-sheet">
      <div class="sim-doc-watermark" aria-hidden="true">نموذج محاكاة – غير رسمي</div>
      <h2>الصفحة الثانية: إفادة محاكاة نشر الإعلان</h2>
      <dl class="sim-dl">
        <div><dt>الاسم الرباعي</dt><dd>{{ $publication->citizen_name }}</dd></div>
        <div><dt>محافظة الإصدار</dt><dd>{{ $publication->card_issue_governorate }}</dd></div>
        <div><dt>رقم طلب النشر</dt><dd dir="ltr">{{ $publication->request_number }}</dd></div>
        <div><dt>تاريخ النشر التجريبي</dt><dd dir="ltr">{{ $publication->simulated_publication_date?->format('Y-m-d') }}</dd></div>
        <div><dt>حالة الطلب</dt><dd>{{ $publication->statusLabel() }}</dd></div>
      </dl>
      <div class="sim-ref-box">
        <div class="sim-ref-box__label">رقم قيد نشر الإعلان</div>
        <div class="sim-ref-box__value">{{ $publication->publication_register_number }}</div>
      </div>
    </article>
  </div>
</section>
@endsection
