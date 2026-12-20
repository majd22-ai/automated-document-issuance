@extends('layouts.public')
@section('title', 'مراجعة الطلب قبل الإرسال')
@include('components.request-wizard-assets')
@section('content')
<section class="section"><div class="container"><div class="card" style="padding:1.5rem;">
  <h1>مراجعة ملخص الطلب</h1>
  @include('components.request-wizard-progress', ['atReview' => true])
  @if($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
  <dl>
    <dt>الخدمة</dt><dd>{{ $service->name }}</dd>
    <dt>نوع الطلب</dt><dd>{{ \App\Models\GovernmentService::OPERATIONS[$service->operation] }}</dd>
    <dt>المواطن</dt><dd>{{ auth()->user()->name }}</dd>
    <dt>الرقم الوطني</dt><dd>{{ auth()->user()->nationalIdentity() }}</dd>
    <dt>الرسوم المسجلة</dt><dd>{{ $service->fee !== null ? $service->fee.' '.$service->currency : 'لم تحدّد' }} — لم يتم تحصيل رسوم ضمن هذه الخطوة.</dd>
    @foreach($service->application_fields ?? [] as $field)
      @continue($service->code === 'license-first-issue' && in_array($field['key'], ['license_class', 'city', 'residence_address', 'street', 'building_number', 'alternate_phone', 'social_status', 'education_level', 'blood_type', 'relative_one_name', 'relative_one_relation', 'relative_one_phone', 'relative_two_name', 'relative_two_relation', 'relative_two_phone'], true))
      <dt>{{ $field['label'] }}</dt><dd>{{ filled($preview['payload']['data'][$field['key']] ?? null) ? $preview['payload']['data'][$field['key']] : 'غير مسجل' }}</dd>
    @endforeach
    @if($service->code === 'license-first-issue')
      @foreach([
        'license_class' => 'فئة الرخصة المطلوبة',
        'city' => 'المدينة أو القرية',
        'residence_address' => 'عنوان السكن',
        'street' => 'الشارع',
        'building_number' => 'رقم المبنى',
        'alternate_phone' => 'هاتف بديل',
        'social_status' => 'الحالة الاجتماعية',
        'education_level' => 'المستوى التعليمي',
        'blood_type' => 'فصيلة الدم (اختياري)',
        'relative_one_name' => 'اسم القريب الأول',
        'relative_one_relation' => 'صلة القرابة',
        'relative_one_phone' => 'هاتف القريب الأول',
        'relative_two_name' => 'اسم القريب الثاني',
        'relative_two_relation' => 'صلة القرابة',
        'relative_two_phone' => 'هاتف القريب الثاني',
      ] as $key => $label)
        <dt>{{ $label }}</dt><dd>{{ filled($preview['payload']['data'][$key] ?? null) ? $preview['payload']['data'][$key] : 'غير مسجل' }}</dd>
      @endforeach
      @if(array_key_exists('training_completed', $preview['payload']['data'] ?? []))
        <dt>إكمال التدريب</dt><dd>{{ ($preview['payload']['data']['training_completed'] ?? false) ? 'تم' : 'لم يتم' }}</dd>
      @endif
    @endif
    <dt>الملاحظات</dt><dd>{{ $preview['payload']['notes'] ?? 'لا توجد ملاحظات' }}</dd>
  </dl>
  <p>سيعاد التحقق من بياناتك وأهلية الخدمة عند التأكيد. صلاحية هذا الملخص 30 دقيقة.</p>
  <h2>مرفقات الطلب</h2>
  @include('components.attachment-list', ['attachments' => auth()->user()->attachments()->where('government_service_id', $service->id)->whereNull('citizen_service_request_id')->get()])
  <form method="POST" action="{{ route('citizen.services.submit', $service) }}">
    @csrf
    <input type="hidden" name="preview_token" value="{{ $token }}">
    <div class="form-group"><label for="request-declaration"><input type="checkbox" id="request-declaration" name="declaration" value="1" required> أقر بأن البيانات المعروضة صحيحة وتخصني، وأؤكد إرسال الطلب.</label></div>
    <button class="btn btn-primary" type="submit">تأكيد إرسال الطلب</button>
    <a class="btn btn-outline" href="{{ route('citizen.applications.create', ['service' => $service->code, 'edit' => $token]) }}">العودة لتعديل البيانات</a>
  </form>
</div></div></section>
@endsection
