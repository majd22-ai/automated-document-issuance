@extends('layouts.public')
@section('title', 'محاكاة نشر إعلان فقدان بطاقة شخصية – صحيفة الثورة')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/lost-card-simulation.css') }}?v={{ filemtime(public_path('css/lost-card-simulation.css')) }}">
@endpush
@push('scripts')
<script src="{{ asset('js/lost-card-simulation.js') }}?v={{ filemtime(public_path('js/lost-card-simulation.js')) }}" defer></script>
@endpush
@section('content')
<section class="section sim-lost-page">
  <div class="container">
    <div class="ops-page-head">
      <h1>محاكاة نشر إعلان فقدان بطاقة شخصية – صحيفة الثورة</h1>
      <p class="ops-help">تتيح هذه الخدمة محاكاة إجراءات تقديم إعلان فقدان بطاقة شخصية للنشر الصحفي، واستلام رقم قيد نشر تجريبي وإفادة محاكاة.</p>
    </div>

    @include('operations.messages')
    @if($errors->any())
      <div class="alert alert-danger" role="alert">
        <ul>@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
      </div>
    @endif

    @include('simulations.lost-card._steps', ['currentStep' => 3])

    <form method="POST" action="{{ route('simulation.lost-card.publication.verify') }}" class="sim-card">
      @csrf
      <h2>الخطوة الأولى: التحقق من رقم بلاغ فقدان البطاقة</h2>
      <div class="sim-grid-2">
        <div class="form-group">
          <label class="form-label" for="police_report_number">رقم بلاغ فقدان البطاقة *</label>
          <input class="form-control" id="police_report_number" name="police_report_number" type="text" dir="ltr" required maxlength="40" value="{{ old('police_report_number', $verifiedReport?->report_number) }}" placeholder="SIM-POL-2026-000001">
        </div>
        <div class="form-group" style="display:flex;align-items:flex-end;gap:10px;flex-wrap:wrap;">
          <button type="submit" class="btn btn-primary">التحقق</button>
          @if(!$verifiedReport)
            @if(!empty($latestReport))
              <a class="btn btn-outline" href="{{ route('simulation.lost-card.police.show', $latestReport) }}">العودة إلى سند البلاغ</a>
            @else
              <a class="btn btn-outline" href="{{ route('simulation.lost-card.index') }}">العودة لبوابة المحاكاة</a>
            @endif
          @endif
        </div>
      </div>
    </form>

    @if($verifiedReport)
      <form method="POST" action="{{ route('simulation.lost-card.publication.review') }}" class="sim-card">
        @csrf
        <input type="hidden" name="police_report_number" value="{{ $verifiedReport->report_number }}">
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">
        <h2>بيانات البلاغ المسترجعة تلقائيًا</h2>
        <dl class="sim-dl">
          <div><dt>الاسم الرباعي</dt><dd>{{ $verifiedReport->citizen_name }}</dd></div>
          <div><dt>رقم بلاغ الشرطة</dt><dd dir="ltr">{{ $verifiedReport->report_number }}</dd></div>
          <div><dt>تاريخ البلاغ</dt><dd dir="ltr">{{ $verifiedReport->report_date?->format('Y-m-d H:i') }}</dd></div>
          <div><dt>اسم قسم الشرطة التجريبي</dt><dd>{{ $verifiedReport->police_station_name }}</dd></div>
          <div><dt>تاريخ فقدان البطاقة</dt><dd dir="ltr">{{ $verifiedReport->loss_date?->format('Y-m-d') }}</dd></div>
          <div><dt>مكان فقدان البطاقة</dt><dd>{{ $verifiedReport->loss_location }}</dd></div>
        </dl>

        <h2 style="margin-top:18px;">استكمال بيانات طلب محاكاة النشر</h2>
        <div class="sim-grid-2">
          <div class="form-group">
            <label class="form-label" for="card_number">رقم البطاقة الشخصية المفقودة (اختياري)</label>
            <input class="form-control" id="card_number" name="card_number" type="text" dir="ltr" maxlength="40" value="{{ old('card_number', $verifiedReport->national_number) }}">
          </div>

          <div class="form-group">
            <label class="form-label" for="card_issue_date">تاريخ إصدار البطاقة (اختياري)</label>
            <input class="form-control" id="card_issue_date" name="card_issue_date" type="date" max="{{ today()->format('Y-m-d') }}" value="{{ old('card_issue_date') }}">
          </div>

          <div class="form-group">
            <label class="form-label" for="card_issue_governorate">محافظة إصدار البطاقة *</label>
            <select class="form-control" id="card_issue_governorate" name="card_issue_governorate" required>
              <option value="">اختر المحافظة</option>
              @foreach($governorates as $gov)
                <option value="{{ $gov }}" @selected(old('card_issue_governorate') === $gov)>{{ $gov }}</option>
              @endforeach
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="phone_number">رقم الهاتف *</label>
            <input class="form-control" id="phone_number" name="phone_number" type="tel" dir="ltr" required maxlength="30" value="{{ old('phone_number', $user->phone) }}" placeholder="771234567">
          </div>
        </div>

        <div class="sim-actions">
          <button type="submit" class="btn btn-primary">مراجعة طلب النشر</button>
          <a class="btn btn-outline" href="{{ route('simulation.lost-card.police.show', $verifiedReport) }}">العودة إلى سند البلاغ</a>
        </div>
      </form>
    @endif
  </div>
</section>
@endsection
