@extends('layouts.public')
@section('title', 'مراجعة طلب محاكاة النشر — صحيفة الثورة')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/lost-card-simulation.css') }}?v={{ filemtime(public_path('css/lost-card-simulation.css')) }}">
@endpush
@section('content')
<section class="section sim-lost-page">
  <div class="container">
    @include('simulations.lost-card._steps', ['currentStep' => 3])

    <form method="POST" action="{{ route('simulation.lost-card.publication.store') }}" class="sim-card">
      @csrf
      <input type="hidden" name="police_report_number" value="{{ $report->report_number }}">
      <input type="hidden" name="card_number" value="{{ $draft['card_number'] ?? '' }}">
      <input type="hidden" name="card_issue_date" value="{{ $draft['card_issue_date'] ?? '' }}">
      <input type="hidden" name="card_issue_governorate" value="{{ $draft['card_issue_governorate'] }}">
      <input type="hidden" name="phone_number" value="{{ $draft['phone_number'] }}">
      <input type="hidden" name="idempotency_key" value="{{ $draft['idempotency_key'] ?? '' }}">

      <h1>مراجعة بيانات طلب محاكاة النشر</h1>
      <dl class="sim-dl">
        <div><dt>الاسم الرباعي</dt><dd>{{ $report->citizen_name }}</dd></div>
        <div><dt>رقم البطاقة المفقودة</dt><dd dir="ltr">{{ ($draft['card_number'] ?? '') ?: 'غير متوفر' }}</dd></div>
        <div><dt>تاريخ إصدار البطاقة</dt><dd dir="ltr">{{ ($draft['card_issue_date'] ?? '') ?: 'غير متوفر' }}</dd></div>
        <div><dt>محافظة إصدار البطاقة</dt><dd>{{ $draft['card_issue_governorate'] }}</dd></div>
        <div><dt>تاريخ فقدان البطاقة</dt><dd dir="ltr">{{ $report->loss_date?->format('Y-m-d') }}</dd></div>
        <div><dt>مكان فقدان البطاقة</dt><dd>{{ $report->loss_location }}</dd></div>
        <div><dt>رقم بلاغ الشرطة</dt><dd dir="ltr">{{ $report->report_number }}</dd></div>
        <div><dt>اسم قسم الشرطة التجريبي</dt><dd>{{ $report->police_station_name }}</dd></div>
        <div><dt>رقم الهاتف</dt><dd dir="ltr">{{ $draft['phone_number'] }}</dd></div>
      </dl>

      <div class="form-group" style="margin-top:16px;">
        <label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;">
          <input type="checkbox" name="declaration" value="1" required style="width:20px;height:20px;margin-top:3px;">
          <span>أقر بأن البيانات المدخلة صحيحة، وأفهم أن هذه العملية محاكاة إلكترونية وليست نشراً حقيقياً في صحيفة الثورة.</span>
        </label>
      </div>

      <div class="sim-actions">
        <button type="submit" class="btn btn-primary">تأكيد وإرسال طلب النشر التجريبي</button>
        <a class="btn btn-outline" href="{{ route('simulation.lost-card.publication.start', ['report' => $report->report_number]) }}">تعديل البيانات</a>
      </div>
    </form>
  </div>
</section>
@endsection
