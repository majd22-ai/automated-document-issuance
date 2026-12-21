@extends('layouts.public')
@section('title', 'تجديد البطاقة الشخصية')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/identity-card-wizard.css') }}?v={{ filemtime(public_path('css/identity-card-wizard.css')) }}">
@endpush
@section('content')
@php
    $submitted = $form->submitted_at && ! $form->correctionIsOpen();
    $ready = $previous && $form->current_step === 7 && $form->photo && $copy
        && ! in_array($form->photo->review_status, ['rejected', 'replacement_required'], true)
        && ! in_array($copy->review_status, ['rejected', 'replacement_required'], true)
        && (! $requiresBack || ($back && ! in_array($back->review_status, ['rejected', 'replacement_required'], true)
            && in_array($copy->mime_type, ['image/jpeg', 'image/png'], true)));
    $step = $submitted || $ready ? 3 : ($previous ? 2 : 1);
    $steps = [1 => 'الرقم الوطني', 2 => 'مرفقات التجديد', 3 => 'المراجعة والإقرار'];
    $completion = (int) round($step / count($steps) * 100);
@endphp
<section class="section identity-wizard">
  <div class="container">
    <div class="identity-heading">
      <div><h1>تجديد البطاقة الشخصية</h1><p>مرجع الاستمارة: <bdi>{{ $form->reference }}</bdi></p></div>
      <p>الخطوة {{ $step }} من {{ count($steps) }}</p>
    </div>
    <nav aria-label="مراحل الاستمارة">
      <ol class="identity-progress identity-progress--3">
        @foreach($steps as $number => $title)
          <li @class(['is-current' => $number === $step]) @if($number === $step) aria-current="step" @endif><span>{{ $number }}</span>{{ $title }}</li>
        @endforeach
      </ol>
    </nav>
    <div class="identity-completion-wrap">
      <label for="renewal-completion"><span>نسبة تقدم الاستمارة</span><bdi dir="ltr">{{ $completion }}%</bdi></label>
      <progress id="renewal-completion" max="100" value="{{ $completion }}">{{ $completion }}%</progress>
    </div>

    @if(session('status'))<p class="identity-notice" role="status">{{ session('status') }}</p>@endif
    @if($errors->any())
      <div class="identity-error" role="alert"><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>
    @endif
    @if($form->correctionIsOpen())<p class="identity-error">سبب الاستكمال: {{ $form->correction_reason }}</p>@endif

    @if($submitted)
      <div class="identity-panel">
        <h2>تم تقديم طلب التجديد</h2>
        <p>الحالة: {{ $form->application?->detailedStatus()['label'] ?? $form->statusLabel() }}</p>
        <a class="btn btn-primary" href="{{ route('citizen.applications.show', $form->citizen_service_request_id) }}">متابعة الطلب</a>
        @if($form->application && in_array($form->application->status, ['accepted', 'approved', 'processing', 'completed'], true)
            && app(\App\Services\Identity\IdentityJourney::class)->paid($form->application)
            && $form->application->appointments()->whereIn('status', ['booked', 'confirmed', 'completed'])->exists())
          <a class="btn btn-outline" href="{{ route('citizen.identity-renewal.pickup-form', $form) }}">استلام النموذج الإلكتروني</a>
        @endif
      </div>
    @elseif(!$previous)
      <form data-field-errors class="identity-panel" action="{{ route('citizen.identity-renewal.save', $form) }}" method="post">
        @csrf
        <input type="hidden" name="version" value="{{ $form->version }}">
        <input type="hidden" name="action" value="lookup">
        <div class="identity-field">
          <label for="renewal-national-id">الرقم الوطني</label>
          <input id="renewal-national-id" name="national_id" value="{{ old('national_id') }}" maxlength="30" inputmode="numeric" dir="ltr" required>
        </div>
        <div class="identity-actions"><button class="btn btn-primary" type="submit">التحقق والمتابعة</button></div>
      </form>
    @else
      <div class="identity-panel identity-field-grid">
        @foreach([
          'الرقم الوطني' => data_get($form->data, 'national_id', $form->citizen->nationalIdentity()),
          'الاسم الكامل' => data_get($form->data, 'applicant_name', $form->citizen->name),
          'تاريخ الميلاد' => data_get($form->data, 'birth_date'),
          'مكان الميلاد' => data_get($form->data, 'birth_place'),
          'رقم البطاقة' => $previous->document_number,
          'تاريخ انتهاء الصلاحية' => $previous->expires_at?->format('Y-m-d'),
        ] as $label => $value)
          @if(filled($value))
            <div class="identity-field"><label for="renewal-value-{{ $loop->index }}">{{ $label }}</label><input id="renewal-value-{{ $loop->index }}" value="{{ $value }}" readonly></div>
          @endif
        @endforeach
      </div>
      <form data-field-errors class="identity-panel" action="{{ route('citizen.identity-renewal.save', $form) }}" method="post" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="version" value="{{ $form->version }}">
        <input type="hidden" name="action" value="save">
        <h2>مرفقات التجديد</h2>
        <div class="identity-field-grid">
          <div class="identity-panel identity-field renewal-upload">
            <label for="previous-card"><x-icon name="identity" /> صورة البطاقة المنتهية من الأمام</label>
            <p id="renewal-card-help">أرفق صورة واضحة لوجه البطاقة بصيغة JPG أو PNG.</p>
            <input id="previous-card" type="file" name="previous_card" accept="image/jpeg,image/png" aria-describedby="renewal-card-help">
            @if($copy)<p role="status">صورة وجه البطاقة محفوظة.</p>@endif
          </div>
          <div class="identity-panel identity-field renewal-upload">
            <label for="previous-card-back"><x-icon name="identity" /> صورة البطاقة المنتهية من الخلف</label>
            <p id="renewal-card-back-help">أرفق صورة واضحة لظهر البطاقة بصيغة JPG أو PNG.</p>
            <input id="previous-card-back" type="file" name="previous_card_back" accept="image/jpeg,image/png" aria-describedby="renewal-card-back-help">
            @if($back)<p role="status">صورة ظهر البطاقة محفوظة.</p>@endif
          </div>
        </div>
        <div class="identity-panel identity-field renewal-upload">
          <label for="renewal-photo"><x-icon name="user" /> الصورة الشخصية الجديدة</label>
          <p id="renewal-photo-help">JPG أو PNG. الأبعاد ٦٠٠ × ٦٠٠ على الأقل، والحد الأقصى {{ config('identity_card.photo.max_kb') }} كيلوبايت.</p>
          <input id="renewal-photo" type="file" name="photo" accept="image/jpeg,image/png" aria-describedby="renewal-photo-help">
          @if($form->photo)<img class="identity-photo" src="{{ route('citizen.identity-card.photo', $form) }}" alt="الصورة الشخصية المحفوظة">@endif
        </div>
        <button class="btn btn-primary" type="submit">حفظ المرفقات</button>
      </form>
      @if($ready)
        <form data-field-errors class="identity-panel" action="{{ route('citizen.identity-card.submit', $form) }}" method="post">
          @csrf
          <input type="hidden" name="version" value="{{ $form->version }}">
          <input type="hidden" name="review_token" value="{{ $reviewToken }}">
          <h2>المراجعة والإقرار</h2>
          <h3>ملخص الشروط والأحكام</h3>
          <ul>
            <li>يُقدَّم طلب التجديد باستخدام الرقم الوطني لصاحب البطاقة ومن حسابه.</li>
            <li>تُرفق صور واضحة لوجهي البطاقة المنتهية وصورة شخصية جديدة.</li>
            <li>تتم مراجعة طلبك وسداد الرسوم عن بُعد. يخصص موعد المركز لاستلام البطاقة بعد تجهيزها.</li>
          </ul>
          <label><input type="checkbox" name="declaration" value="1" required> أوافق على الشروط وأقر بصحة البيانات والمرفقات.</label>
          <div class="identity-actions"><button class="btn btn-primary" type="submit">تقديم طلب التجديد</button></div>
        </form>
      @endif
    @endif
  </div>
</section>
@endsection
