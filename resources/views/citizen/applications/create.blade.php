@extends('layouts.public')
@section('title', 'بدء الخدمة - منصة الإصدار الآلي')
@section('content')
@php($draftData = $draftData ?? [])
@php
  $prefillUser = auth()->user();
  $prefillMap = [
    'full_name' => $prefillUser?->name,
    'head_full_name' => $prefillUser?->name,
    'national_id' => $prefillUser?->nationalIdentity(),
    'head_national_id' => $prefillUser?->nationalIdentity(),
    'owner_national_id' => $prefillUser?->nationalIdentity(),
    'residency_number' => $prefillUser?->residency_number,
    'phone' => $prefillUser?->phone,
    'email' => $prefillUser?->email,
    'nationality' => $prefillUser?->nationality ?? 'يمني',
    'residence_address' => $prefillUser?->national_address,
  ];
@endphp
<section class="section"><div class="container"><div class="card" style="padding:1.5rem;">
  <h1>{{ $service->name }}</h1>
  @if($service->is_active && $service->rules_approved)<p><a class="btn btn-outline" href="{{ route('citizen.services.attachments.index', $service) }}">رفع الصور والمستندات ومعاينتها</a></p>@endif
  @if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
  @if(isset($report))@include('components.requirements-result', ['requirementsResult' => $report->toArray()])@endif
  @if($reasons)
    <div class="alert alert-danger" role="alert"><h2>لا يمكن بدء الخدمة</h2><ul>@foreach($reasons as $reason)<li>{{ $reason }}</li>@endforeach</ul></div>
    <p>يمكن استكمال بيانات الاتصال من الملف الشخصي، أما التحقق الرسمي والشروط والموانع فتراجع لدى الجهة المختصة.</p>
  @else
    <h2>استوفيت فحوص الأهلية المسجلة حاليًا</h2>
    <p>الخدمة المحددة: {{ $service->name }} — الرمز: {{ $service->code }}</p>
    <p role="status">لم يتم إنشاء طلب بعد. أدخل البيانات ثم راجع الملخص وأقر بصحتها قبل الإرسال.</p>
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <p>مقدم الطلب: {{ auth()->user()->name }} — الرقم الوطني: {{ auth()->user()->nationalIdentity() }}</p>
    <form method="POST" action="{{ route('citizen.services.preview', $service) }}">
      @csrf
      @if(\App\Services\DocumentRenewal::applies($service))
        <label for="renewal-previous">الوثيقة المطلوب تجديدها</label>
        <select id="renewal-previous" class="form-control" name="data[previous_document_id]" required>
          <option value="">اختر الوثيقة</option>
          @foreach(auth()->user()->documents()->where('document_type_code', $service->document_type)->whereDoesntHave('successor')->get() as $previous)
            @continue(!app(\App\Services\Requirements\PriorDocumentRequirements::class)->evaluate(auth()->user(), $service, $previous)[1])
            @php($class = \App\Services\DocumentRenewal::licenseClass($previous))
            @continue($service->code === 'license-renewal' && !$class)
            <option value="{{ $previous->id }}">{{ $previous->document_number }} · {{ $previous->expires_at->format('Y-m-d') }}{{ $class ? ' · '.$class : '' }}</option>
          @endforeach
        </select>
      @endif
      @if($service->code === 'license-first-issue')
        @include('components.driving-license-fields')
        @foreach($service->application_fields ?? [] as $field)
          @unless(in_array($field['key'], ['license_class','city','residence_address','street','building_number','alternate_phone','social_status','education_level','blood_type','relative_one_name','relative_one_relation','relative_one_phone','relative_two_name','relative_two_relation','relative_two_phone'], true))
            <div class="form-group"><label class="form-label" for="request-{{ $field['key'] }}">{{ $field['label'] }} {{ $field['required'] ? '(مطلوب)' : '(اختياري)' }}</label>
              @if($field['type'] === 'textarea')<textarea class="form-control" id="request-{{ $field['key'] }}" name="data[{{ $field['key'] }}]" maxlength="{{ $field['max_length'] ?? 1000 }}" @required($field['required'])>{{ old('data.'.$field['key']) }}</textarea>
              @else<input class="form-control" id="request-{{ $field['key'] }}" name="data[{{ $field['key'] }}]" type="{{ ['text'=>'text','integer'=>'number','date'=>'date'][$field['type']] }}" value="{{ old('data.'.$field['key']) }}" @required($field['required'])>@endif
            </div>
          @endunless
        @endforeach
      @elseif($service->code === 'birth-certificate-first-issue')
        @include('components.birth-certificate-fields')
      @else
      @foreach($service->application_fields ?? [] as $field)
        @php
          $fieldValue = old('data.'.$field['key'], $draftData[$field['key']] ?? ($prefillMap[$field['key']] ?? null));
          $fieldValue = is_scalar($fieldValue) ? $fieldValue : '';
        @endphp
        <div class="form-group"><label class="form-label" for="request-{{ $field['key'] }}">{{ $field['label'] }} {{ $field['required'] ? '(مطلوب)' : '(اختياري)' }}</label>
          @if($field['type'] === 'textarea')
            <textarea class="form-control" id="request-{{ $field['key'] }}" name="data[{{ $field['key'] }}]" maxlength="{{ $field['max_length'] ?? 1000 }}" @required($field['required'])>{{ $fieldValue }}</textarea>
          @elseif($field['type'] === 'select')
            <select class="form-control" id="request-{{ $field['key'] }}" name="data[{{ $field['key'] }}]" @required($field['required'])>
              <option value="">-- اختر --</option>
              @foreach($field['options'] ?? [] as $option)
                <option value="{{ $option }}" @selected($fieldValue === $option)>{{ $option }}</option>
              @endforeach
            </select>
          @else
            <input class="form-control" id="request-{{ $field['key'] }}" name="data[{{ $field['key'] }}]" type="{{ ['text' => 'text', 'integer' => 'number', 'date' => 'date'][$field['type']] }}" value="{{ $fieldValue }}" @if($field['type'] === 'text') maxlength="{{ $field['max_length'] ?? 1000 }}" @endif @required($field['required'])>
          @endif
        </div>
      @endforeach
      @endif
      <div class="form-group"><label class="form-label" for="request-notes">ملاحظات الطلب (اختياري)</label><textarea class="form-control" id="request-notes" name="notes" maxlength="2000">{{ is_string(old('notes', $draft->payload['notes'] ?? '')) ? old('notes', $draft->payload['notes'] ?? '') : '' }}</textarea></div>
      @if($service->code === 'license-first-issue')
        <button type="submit" class="btn btn-outline" formaction="{{ route('citizen.services.driving-license-draft.store', $service) }}" formnovalidate>حفظ المسودة</button>
      @elseif($service->code === 'birth-certificate-first-issue')
        <button type="submit" class="btn btn-outline" formaction="{{ route('citizen.birth-certificates.drafts.store') }}" formnovalidate>حفظ كمسودة</button>
      @endif
      <button type="submit" class="btn btn-primary">مراجعة ملخص الطلب</button>
    </form>
  @endif
  <p><a href="{{ $service->publicUrl() }}">شروط الخدمة</a> / <a href="{{ route('citizen.data') }}">بياناتي</a> / <a href="{{ route('citizen.applications.index') }}">طلباتي</a></p>
</div></div></section>
@endsection
