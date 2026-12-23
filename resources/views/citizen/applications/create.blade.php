@extends('layouts.public')
@section('title', 'بدء الخدمة - منصة الإصدار الآلي')
@include('components.request-wizard-assets')
@section('content')
@php
  $draftData = $draftData ?? [];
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
  @if($reasons && $service->is_active && $service->rules_approved)<p><a class="btn btn-outline" href="{{ route('citizen.services.attachments.index', $service) }}">رفع الصور والمستندات ومعاينتها</a></p>@endif
  @if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
  @if(isset($report))@include('components.requirements-result', ['requirementsResult' => $report->toArray()])@endif
  @if($reasons)
    <div class="alert alert-danger" role="alert" style="display:flex;flex-direction:column;align-items:flex-start;gap:.5rem;margin-top:1rem;"><h2 style="margin:0;font-size:1.1rem;">لا يمكن بدء الخدمة</h2><ul style="margin:0;padding-inline-start:1.25rem;">@foreach($reasons as $reason)<li>{{ $reason }}</li>@endforeach</ul></div>
    <p>يمكن استكمال بيانات الاتصال من الملف الشخصي، أما التحقق الرسمي والشروط والموانع فتراجع لدى الجهة المختصة.</p>
  @else
    <p role="status">لم يتم إنشاء طلب بعد. أدخل البيانات ثم راجع الملخص وأقر بصحتها قبل الإرسال.</p>
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ route('citizen.services.preview', $service) }}"
          data-request-wizard
          data-start-step="{{ isset($editPayload) || isset($draft) ? 2 : 1 }}">
      @csrf
      @include('components.request-wizard-progress')
      <section class="identity-panel" data-request-step>
        <h2>مقدم الطلب</h2>
        <p>{{ auth()->user()->name }} — الرقم الوطني <bdi>{{ auth()->user()->nationalIdentity() }}</bdi></p>
        <p>استوفيت فحوص الأهلية المسجلة حاليًا.</p>
      </section>
      @if($service->code === 'license-first-issue')
        @include('components.driving-license-fields')
      @elseif($service->code === 'birth-certificate-first-issue')
        @include('components.birth-certificate-fields')
      @else
        <section class="identity-panel" data-request-step>
          <h2>بيانات الخدمة</h2>
      @if(\App\Services\DocumentRenewal::applies($service))
        <label for="renewal-previous">الوثيقة المطلوب تجديدها</label>
        <select id="renewal-previous" class="form-control" name="data[previous_document_id]" required>
          <option value="">اختر الوثيقة</option>
          @foreach(auth()->user()->documents()->where('document_type_code', $service->document_type)->whereDoesntHave('successor')->get() as $previous)
            @continue(!app(\App\Services\Requirements\PriorDocumentRequirements::class)->evaluate(auth()->user(), $service, $previous)[1])
            @php
              $class = \App\Services\DocumentRenewal::licenseClass($previous);
              $selectedDocument = old('data.previous_document_id', $draftData['previous_document_id'] ?? null);
            @endphp
            @continue($service->code === 'license-renewal' && !$class)
            <option value="{{ $previous->id }}" @selected(is_scalar($selectedDocument) && (string) $selectedDocument === (string) $previous->id)>{{ $previous->document_number }} · {{ $previous->expires_at->format('Y-m-d') }}{{ $class ? ' · '.$class : '' }}</option>
          @endforeach
        </select>
      @endif
          @include('components.service-application-fields', ['fields' => $service->application_fields ?? []])
          @if(empty($service->application_fields) && !\App\Services\DocumentRenewal::applies($service))
            <p>تعتمد هذه الخدمة على البيانات المسجلة في حسابك.</p>
          @endif
        </section>
      @endif
      <section class="identity-panel" data-request-step>
      <h2>المرفقات والملاحظات</h2>
      <p><a class="btn btn-outline" href="{{ route('citizen.services.attachments.index', $service) }}" target="_blank" rel="noopener">إدارة المرفقات (يفتح في تبويب جديد)</a></p>
      <div class="form-group"><label class="form-label" for="request-notes">ملاحظات الطلب (اختياري)</label><textarea class="form-control" id="request-notes" name="notes" maxlength="2000">{{ is_string(old('notes', $editPayload['notes'] ?? $draft->payload['notes'] ?? '')) ? old('notes', $editPayload['notes'] ?? $draft->payload['notes'] ?? '') : '' }}</textarea></div>
      </section>
      @include('components.request-wizard-controls')
      <div class="identity-actions">
      <button type="submit" class="btn btn-primary" data-request-final>مراجعة ملخص الطلب</button>
      @if($service->code === 'license-first-issue')
        <button type="submit" class="btn btn-outline" formaction="{{ route('citizen.services.driving-license-draft.store', $service) }}" formnovalidate>حفظ المسودة</button>
      @elseif($service->code === 'birth-certificate-first-issue')
        <button type="submit" class="btn btn-outline" formaction="{{ route('citizen.birth-certificates.drafts.store') }}" formnovalidate>حفظ كمسودة</button>
      @endif
      </div>
    </form>
  @endif
  <p><a href="{{ $service->publicUrl() }}">شروط الخدمة</a> / <a href="{{ route('citizen.dashboard') }}">بياناتي</a> / <a href="{{ route('citizen.applications.index') }}">طلباتي</a></p>
</div></div></section>
@endsection
