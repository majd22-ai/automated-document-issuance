@extends('layouts.public')
@section('title', 'بلاغ فقدان بطاقة شخصية – محاكاة قسم الشرطة')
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
      <h1>بلاغ فقدان بطاقة شخصية – محاكاة قسم الشرطة</h1>
      <p class="ops-help">تتيح هذه الخدمة للمواطن محاكاة تقديم بلاغ عن فقدان البطاقة الشخصية، والحصول على سند إثبات بلاغ تجريبي برقم قيد فريد.</p>
    </div>

    @include('operations.messages')
    @if($errors->any())
      <div class="alert alert-danger" role="alert">
        <ul>@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
      </div>
    @endif

    @include('simulations.lost-card._steps', ['currentStep' => 1])

    <form method="POST" action="{{ route('simulation.lost-card.police.store') }}" class="sim-card">
      @csrf
      <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">
      <h2>نموذج تقديم بلاغ فقدان البطاقة الشخصية</h2>

      <div class="sim-grid-2">
        <div class="form-group">
          <label class="form-label" for="citizen_name">الاسم الرباعي كما هو في البطاقة *</label>
          <input class="form-control" id="citizen_name" name="citizen_name" type="text" required maxlength="150" value="{{ old('citizen_name', $user->name) }}">
        </div>

        <div class="form-group">
          <label class="form-label" for="national_number">الرقم الوطني (اختياري)</label>
          <input class="form-control" id="national_number" name="national_number" type="text" dir="ltr" maxlength="30" value="{{ old('national_number', $user->nationalIdentity()) }}">
        </div>

        <div class="form-group">
          <label class="form-label" for="residence">مكان السكن (المحافظة) *</label>
          <select class="form-control" id="residence" name="residence" required>
            <option value="">اختر المحافظة</option>
            @foreach($governorates as $gov)
              <option value="{{ $gov }}" @selected(old('residence', $user->national_address) === $gov)>{{ $gov }}</option>
            @endforeach
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="loss_date">تاريخ فقدان البطاقة *</label>
          <input class="form-control" id="loss_date" name="loss_date" type="date" required max="{{ today()->format('Y-m-d') }}" value="{{ old('loss_date', today()->format('Y-m-d')) }}">
        </div>

        <div class="form-group">
          <label class="form-label" for="loss_location">مكان فقدان البطاقة *</label>
          <input class="form-control" id="loss_location" name="loss_location" type="text" required maxlength="200" value="{{ old('loss_location') }}" placeholder="مثال: شارع الزبيري - أمانة العاصمة">
        </div>

        <div class="form-group">
          <label class="form-label" for="loss_circumstances">ظروف فقدان البطاقة (اختياري)</label>
          <select class="form-control" id="loss_circumstances" name="loss_circumstances">
            <option value="">اختر ظروف الفقدان</option>
            @foreach($circumstances as $key => $label)
              <option value="{{ $key }}" @selected(old('loss_circumstances') === $key)>{{ $label }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="form-group" data-sim-extra-details @if(old('loss_circumstances') !== 'other' && !old('additional_details')) hidden @endif>
        <label class="form-label" for="additional_details">تفاصيل إضافية</label>
        <textarea class="form-control" id="additional_details" name="additional_details" rows="3" maxlength="1000" placeholder="أدخل أي تفاصيل إضافية حول ظروف فقدان البطاقة">{{ old('additional_details') }}</textarea>
      </div>

      <div class="sim-actions">
        <button type="submit" class="btn btn-primary">تقديم البلاغ</button>
        <a class="btn btn-outline" href="{{ route('simulation.lost-card.index') }}">العودة لبوابة المحاكاة</a>
      </div>
    </form>
  </div>
</section>
@endsection
