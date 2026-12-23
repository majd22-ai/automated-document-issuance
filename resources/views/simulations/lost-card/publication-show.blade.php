@extends('layouts.public')
@section('title', 'إفادة محاكاة نشر إعلان فقدان بطاقة شخصية')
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
    @include('simulations.lost-card._steps', ['currentStep' => 4])

    <article class="sim-card">
      <h1>تمت محاكاة نشر الإعلان وإصدار الإفادة بنجاح</h1>
      <div class="sim-ref-box">
        <div class="sim-ref-box__label">رقم قيد النشر التجريبي</div>
        <div class="sim-ref-box__value">{{ $publication->publication_register_number }}</div>
        <div class="sim-actions" style="justify-content:center;">
          <button type="button" class="btn btn-outline" data-sim-copy="{{ $publication->publication_register_number }}" data-sim-copy-msg="تم نسخ رقم قيد النشر بنجاح" data-sim-copy-status="pub-copy-status">نسخ رقم قيد النشر</button>
          <a class="btn btn-outline" href="{{ route('simulation.lost-card.publication.newspaper', ['publication' => $publication, 'preview' => 1]) }}" target="_blank" rel="noopener">معاينة صفحة الصحيفة PDF</a>
          <a class="btn btn-outline" href="{{ route('simulation.lost-card.publication.certificate', ['publication' => $publication, 'preview' => 1]) }}" target="_blank" rel="noopener">معاينة إفادة النشر PDF</a>
          <a class="btn btn-outline" href="{{ route('simulation.lost-card.publication.certificate', $publication) }}">تحميل الإفادة PDF</a>
        </div>
        <p id="pub-copy-status" class="sim-copy-status" role="status" aria-live="polite"></p>
      </div>

      @if($publication->policeReport && (int) $publication->policeReport->citizen_id === (int) $publication->citizen_id)
        <form method="POST" action="{{ route('simulation.lost-card.bundle.issue', $publication) }}" class="sim-actions">
          @csrf
          <button type="submit" class="btn btn-primary">إصدار حافظة مستندات بدل فاقد PDF</button>
          @if($publication->bundle)
            <a class="btn btn-outline" href="{{ route('simulation.lost-card.bundle.show', $publication->bundle) }}">عرض الحافظة الصادرة</a>
          @endif
          <a class="btn btn-outline" href="{{ route('simulation.lost-card.publication.start', ['report' => $publication->police_report_number]) }}">العودة إلى طلب النشر</a>
        </form>
      @endif
    </article>

    <article class="sim-doc-sheet">
      <div class="sim-doc-watermark" aria-hidden="true">نموذج محاكاة – غير رسمي</div>
      <h2>إفادة محاكاة نشر إعلان فقدان بطاقة شخصية</h2>
      <dl class="sim-dl">
        <div><dt>اسم المواطن الرباعي</dt><dd>{{ $publication->citizen_name }}</dd></div>
        <div><dt>رقم البطاقة</dt><dd dir="ltr">{{ $publication->card_number ?: 'غير متوفر' }}</dd></div>
        <div><dt>محافظة إصدار البطاقة</dt><dd>{{ $publication->card_issue_governorate }}</dd></div>
        <div><dt>رقم بلاغ الشرطة</dt><dd dir="ltr">{{ $publication->police_report_number }}</dd></div>
        <div><dt>اسم قسم الشرطة</dt><dd>{{ $publication->police_station_name }}</dd></div>
        <div><dt>رقم طلب النشر</dt><dd dir="ltr">{{ $publication->request_number }}</dd></div>
        <div><dt>رقم قيد النشر التجريبي</dt><dd dir="ltr"><strong>{{ $publication->publication_register_number }}</strong></dd></div>
        <div><dt>تاريخ تقديم الطلب</dt><dd dir="ltr">{{ $publication->submission_date?->format('Y-m-d H:i') }}</dd></div>
        <div><dt>تاريخ النشر التجريبي</dt><dd dir="ltr">{{ $publication->simulated_publication_date?->format('Y-m-d') }}</dd></div>
        <div><dt>حالة الطلب</dt><dd>{{ $publication->statusLabel() }}</dd></div>
      </dl>
    </article>
  </div>
</section>
@endsection
