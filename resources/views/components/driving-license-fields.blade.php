@php
  $licenseFields = [
    'license_class' => ['فئة الرخصة المطلوبة', 'text'], 'city' => ['المدينة أو القرية', 'text'],
    'residence_address' => ['عنوان السكن', 'text'], 'street' => ['الشارع', 'text'],
    'building_number' => ['رقم المبنى', 'text'], 'alternate_phone' => ['هاتف بديل', 'tel'],
    'social_status' => ['الحالة الاجتماعية', 'text'], 'education_level' => ['المستوى التعليمي', 'text'],
    'blood_type' => ['فصيلة الدم (اختياري)', 'text'],
    'relative_one_name' => ['اسم القريب الأول', 'text'], 'relative_one_relation' => ['صلة القرابة', 'text'], 'relative_one_phone' => ['هاتف القريب الأول', 'tel'],
    'relative_two_name' => ['اسم القريب الثاني', 'text'], 'relative_two_relation' => ['صلة القرابة', 'text'], 'relative_two_phone' => ['هاتف القريب الثاني', 'tel'],
  ];
@endphp
<section class="identity-panel" data-request-step>
  <h2>الرخصة والسكن</h2>
  <p>تُعرض بيانات الهوية من حسابك الموثق ولا تُعدّل هنا. أضف بيانات السكن والأقارب وفئة الرخصة.</p>
  <p><strong>بيانات المواطن:</strong> {{ auth()->user()->name }} — {{ auth()->user()->nationalIdentity() }} <small>(مصدرها حساب المواطن)</small></p>
  @if($civilIdentity ?? null)
    <p>بيانات الميلاد من السجل المدني التجريبي المرتبط: {{ $civilIdentity->birth_date }} — {{ $civilIdentity->birth_place }} <small>(عرض فقط؛ لا تُخزن نسخة قابلة للتحرير في الطلب)</small></p>
  @endif
  <div class="grid grid-2">
  @foreach($licenseFields as $key => [$label, $type])
    @if($key === 'relative_one_name')
      </div>
      @include('components.service-application-fields', [
        'fields' => array_filter($service->application_fields ?? [], fn ($field) => !isset($licenseFields[$field['key']])),
      ])
      </section>
      <section class="identity-panel" data-request-step>
      <h2>بيانات الأقارب</h2>
      <div class="grid grid-2">
    @endif
    <div class="form-group"><label class="form-label" for="license-{{ $key }}">{{ $label }} @if($key === 'license_class')<span aria-hidden="true">*</span>@endif</label>
      <input class="form-control" id="license-{{ $key }}" name="data[{{ $key }}]" type="{{ $type }}" maxlength="{{ $key === 'license_class' ? 80 : 200 }}" value="{{ old('data.'.$key, $draftData[$key] ?? '') }}" @if($key === 'license_class' && count($service->workflow_rules['license_classes'] ?? [])) list="configured-license-classes" @endif @required($key === 'license_class')>
      @if($key === 'license_class' && count($service->workflow_rules['license_classes'] ?? []))<datalist id="configured-license-classes">@foreach($service->workflow_rules['license_classes'] as $class)<option value="{{ $class }}">@endforeach</datalist>@endif
    </div>
  @endforeach
  </div>
  <p>المعلومات الطبية ونتائج الاختبارات والقرار النهائي أقسام للموظفين المخولين، ولا يعبئها مقدم الطلب.</p>
</section>

