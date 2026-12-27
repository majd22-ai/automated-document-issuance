@extends('layouts.public')
@section('title', 'بدء الخدمة - منصة الإصدار الآلي')
@include('components.request-wizard-assets')
@if(!empty($reasons))
@push('scripts')
<script src="{{ asset('js/service-requirements-modal.js') }}?v={{ filemtime(public_path('js/service-requirements-modal.js')) }}" defer></script>
@endpush
@endif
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
  @if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
  @if(!empty($reasons) && $service->code !== 'birth-certificate-first-issue')
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem;padding:.75rem 1rem;border:1px solid #f5c2c7;background:#fff5f5;border-radius:8px;margin-block:.75rem 1rem;">
      <span>توجد متطلبات غير مكتملة ({{ count($reasons) }}) يجب استيفاؤها قبل إرسال الطلب.</span>
      <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
        @if($service->is_active && $service->rules_approved)
          <a class="btn btn-outline" href="{{ route('citizen.services.attachments.index', $service) }}">رفع الصور والمستندات</a>
        @endif
        <button type="button" class="btn btn-primary" data-requirements-modal-open>عرض الشروط المطلوبة</button>
      </div>
    </div>
  @endif
    <p role="status">لم يتم إنشاء طلب بعد. أدخل البيانات ثم راجع الملخص وأقر بصحتها قبل الإرسال.</p>
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ route('citizen.services.preview', $service) }}"
          data-request-wizard
          data-start-step="{{ isset($editPayload) || isset($draft) ? 2 : 1 }}"
          @if(!empty($reasons)) data-has-unmet-requirements="1" @endif>
      @csrf
      @include('components.request-wizard-progress')
      <section class="identity-panel" data-request-step>
        <h2>مقدم الطلب</h2>
        <p>{{ auth()->user()->name }} — الرقم الوطني <bdi>{{ auth()->user()->nationalIdentity() ?: 'غير مسجل' }}</bdi></p>
        @if(empty($reasons))
          <p>استوفيت فحوص الأهلية المسجلة حاليًا.</p>
        @else
          <p>يمكنك تعبئة البيانات وحفظها كمسودة، وعند النقر على «بدء الخدمة» ستظهر لك قائمة المتطلبات اللازم استيفاؤها.</p>
        @endif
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
      @if($service->code === 'birth-certificate-first-issue')
        @php
          $bcNotice = \App\Models\CitizenAttachment::where('user_id', auth()->id())
              ->where('government_service_id', $service->id)
              ->where('document_code', 'birth_notice')
              ->whereNull('citizen_service_request_id')
              ->latest('id')
              ->first();
        @endphp
        <section class="identity-panel" data-request-step id="bc-inline-attachments"
                 data-bc-notice-root
                 data-upload-url="{{ route('citizen.services.attachments.store', $service) }}">
          <h2>إشعار واقعة الميلاد والملاحظات</h2>
          <p>ارفع <strong>إشعار أو بلاغ واقعة الميلاد</strong> مباشرةً هنا (JPG أو PNG حتى 5 ميجابايت). التحقق من هوية الأب والأم وأفراد الأسرة يتم رقميًا عبر الرقم الوطني ورقم الجوال دون الحاجة لصفحة مرفقات منفصلة.</p>
          <div class="form-group">
            <label class="form-label" for="bc-birth-notice-file">إشعار أو بلاغ واقعة الميلاد *</label>
            <input class="form-control" id="bc-birth-notice-file" type="file" accept="image/jpeg,image/png">
          </div>
          <p class="alert alert-danger" role="alert" data-bc-notice-error hidden style="margin-block:.5rem;"></p>
          <p class="alert alert-success" role="status" data-bc-notice-status @if(!$bcNotice) hidden @endif style="margin-block:.5rem;">
            @if($bcNotice)تم رفع إشعار واقعة الميلاد بنجاح ({{ $bcNotice->display_name }}).@endif
          </p>
          <button type="button" class="btn btn-outline" data-bc-notice-upload>رفع إشعار واقعة الميلاد</button>
          <div class="form-group" style="margin-top:1rem;"><label class="form-label" for="request-notes">ملاحظات الطلب (اختياري)</label><textarea class="form-control" id="request-notes" name="notes" maxlength="2000">{{ is_string(old('notes', $editPayload['notes'] ?? $draft->payload['notes'] ?? '')) ? old('notes', $editPayload['notes'] ?? $draft->payload['notes'] ?? '') : '' }}</textarea></div>
        </section>
      @else
        <section class="identity-panel" data-request-step>
        <h2>المرفقات والملاحظات</h2>
        <p><a class="btn btn-outline" href="{{ route('citizen.services.attachments.index', $service) }}" target="_blank" rel="noopener">إدارة المرفقات (يفتح في تبويب جديد)</a></p>
        <div class="form-group"><label class="form-label" for="request-notes">ملاحظات الطلب (اختياري)</label><textarea class="form-control" id="request-notes" name="notes" maxlength="2000">{{ is_string(old('notes', $editPayload['notes'] ?? $draft->payload['notes'] ?? '')) ? old('notes', $editPayload['notes'] ?? $draft->payload['notes'] ?? '') : '' }}</textarea></div>
        </section>
      @endif
      @include('components.request-wizard-controls')
      <div class="identity-actions">
      <button type="submit" class="btn btn-primary" data-request-final>{{ empty($reasons) ? 'مراجعة ملخص الطلب' : 'بدء الخدمة' }}</button>
      @if($service->code === 'license-first-issue')
        <button type="submit" class="btn btn-outline" formaction="{{ route('citizen.services.driving-license-draft.store', $service) }}" formnovalidate>حفظ المسودة</button>
      @elseif($service->code === 'birth-certificate-first-issue')
        <button type="submit" class="btn btn-outline" formaction="{{ route('citizen.birth-certificates.drafts.store') }}" formnovalidate>حفظ كمسودة</button>
      @endif
      </div>
    </form>
  @if(!empty($reasons))
    <div data-requirements-modal hidden aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="requirements-modal-title"
         style="display:none;position:fixed;inset:0;z-index:1000;background:rgba(15,23,42,.58);align-items:center;justify-content:center;padding:1rem;">
      <div style="background:#fff;border-radius:12px;max-width:560px;width:100%;max-height:85vh;overflow-y:auto;padding:1.5rem;box-shadow:0 20px 50px rgba(0,0,0,.28);">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;border-bottom:1px solid #e2e8f0;padding-bottom:.75rem;margin-bottom:1rem;">
          <h2 id="requirements-modal-title" style="margin:0;font-size:1.2rem;color:#991b1b;">لا يمكن بدء الخدمة — شروط غير مكتملة</h2>
          <button type="button" class="btn btn-outline" data-requirements-modal-close aria-label="إغلاق" style="padding:.25rem .65rem;">✕</button>
        </div>
        <p style="margin-top:0;">يرجى استيفاء المتطلبات التالية قبل إرسال الطلب:</p>
        <ul style="margin:0 0 1.25rem;padding-inline-start:1.25rem;display:grid;gap:.45rem;">
          @foreach($reasons as $reason)
            <li>{{ $reason }}</li>
          @endforeach
        </ul>
        <p style="font-size:.9rem;color:#475569;margin-top:0;">يمكن استكمال بيانات الاتصال من الملف الشخصي ورفع المستندات من صفحة المرفقات، أما التحقق الرسمي والشروط والموانع فتراجع لدى الجهة المختصة.</p>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap;justify-content:flex-end;border-top:1px solid #e2e8f0;padding-top:1rem;">
          @if($service->is_active && $service->rules_approved && $service->code !== 'birth-certificate-first-issue')
            <a class="btn btn-primary" href="{{ route('citizen.services.attachments.index', $service) }}">رفع الصور والمستندات</a>
          @endif
          <a class="btn btn-outline" href="{{ route('profile.edit') }}">الملف الشخصي</a>
          <button type="button" class="btn btn-outline" data-requirements-modal-close>إغلاق</button>
        </div>
      </div>
    </div>
  @endif
  <p><a href="{{ $service->publicUrl() }}">شروط الخدمة</a> / <a href="{{ route('profile.edit') }}">بياناتي</a> / <a href="{{ route('citizen.applications.index') }}">طلباتي</a></p>
</div></div></section>
@endsection
