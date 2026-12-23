@extends('layouts.public')
@section('title', $service->name.' - منصة الإصدار الآلي')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/service-detail.css') }}?v={{ filemtime(public_path('css/service-detail.css')) }}">
@endpush
@section('content')
<section class="page-hero"><div class="container"><h1>{{ $service->name }}</h1><p class="service-hero-meta">{{ \App\Models\GovernmentService::DOCUMENT_TYPES[$service->document_type] }} — {{ \App\Models\GovernmentService::OPERATIONS[$service->operation] }}</p></div></section>
<section class="section service-detail"><div class="container"><div class="grid service-details-grid">
  <div>
    <div class="card mb-3"><h2>وصف الخدمة</h2><p>{{ $service->description ?? 'لم يعتمد وصف الخدمة بعد.' }}</p></div>
    @if($service->code === 'license-first-issue')
      <div class="card mb-3"><h2>خطوات الطلب التجريبي</h2><ol class="requirements-list"><li>التحقق من بيانات الحساب وأي سجل مدني تجريبي مرتبط.</li><li>تعبئة الاستمارة وإرفاق المستندات المحددة في إعدادات الخدمة.</li><li>مراجعة الموظف المختص للطلب.</li><li>سداد الرسوم عند استحقاقها وفق إعدادات الخدمة.</li><li>تسجيل الفحص الطبي واختباري النظري والعملي من الموظفين المخولين.</li><li>تسجيل القرار النهائي ومتابعته من صفحة الطلب.</li></ol><p>الاختبارات والفحص تُسجل يدويًا في بيئة المحاكاة؛ لا يوجد تحقق خارجي تلقائي ولا تصدر رخصة رسمية.</p></div>
      <div class="card mb-3"><h2>فئات الرخصة المتاحة</h2><ul class="requirements-list">@forelse($service->workflow_rules['license_classes'] ?? [] as $licenseClass)<li>{{ $licenseClass }}</li>@empty<li>لم تُضف فئات معتمدة في إعدادات الخدمة بعد.</li>@endforelse</ul><p>المتطلبات والفئات والرسوم والمدة تظهر حسب إعدادات الخدمة المعتمدة داخل النظام.</p></div>
    @endif
    @foreach(['conditions' => 'الشروط والمتطلبات', 'required_documents' => 'المستندات المطلوبة'] as $field => $label)
      @php
        $documents = $service->{$field} ?? [];
        if ($field === 'required_documents' && $service->code === 'identity-first-issue') {
          $documents = ['تُرفع الصورة الشخصية ضمن الخطوة الرابعة من الاستمارة الإلكترونية.'];
        } elseif ($field === 'required_documents' && $service->code === 'license-renewal') {
          $documents = [
            'التحقق الإلكتروني التلقائي من الفحص الطبي المعتمد (لا يُطلب رفع تقرير طبي يدويًا عند توفر فحص إلكتروني سارٍ).',
            'خلو السجل المروري من المخالفات غير المسددة (مع إمكانية السداد الفوري داخل رحلة التجديد عبر جيب وجوالي).',
          ];
        } elseif ($field === 'required_documents' && $service->document_type === 'identity') {
          $identitySections = array_values(config('civil_registry_guides.identity.sections'));
          $documents = $identitySections[$service->operation === 'issue' ? 0 : 1];
        }
      @endphp
      <div class="card mb-3" id="{{ $field === 'required_documents' ? 'requirements' : 'conditions' }}"><h2>{{ $label }}</h2><ul class="requirements-list">@forelse($documents as $item)<li>{{ $item }}</li>@empty<li>لم تُحدّد؛ راجع الجهة المختصة.</li>@endforelse</ul></div>
    @endforeach
    <details class="card mb-3"><summary>ما الذي تتم مراجعته قبل قبول الطلب؟</summary><ul class="requirements-list">
      <li>اكتمال بيانات المواطن والتحقق الموثّق من الهوية واستيفاء الشروط لدى الجهة المختصة.</li>
      @if($service->minimum_age !== null)<li>الحد الأدنى للعمر المسجل: {{ $service->minimum_age }} سنة، ويحتاج تحققًا موثّقًا.</li>@endif
      @if($service->requires_driving_clearance)<li>يلزم اعتماد متطلبات رخصة القيادة.</li>@endif
      @if(in_array('phone', $service->required_fields ?? []))<li>رقم الهاتف مطلوب لهذه الخدمة.</li>@endif
      @if($service->operation === 'renewal')
        <li>وثيقة سابقة مرتبطة بحسابك من النوع نفسه، بحالة معتمدة وتواريخ إصدار وانتهاء معروفة ومتسقة.</li>
        <li>الحالات المقبولة: {{ implode('، ', $service->renewal_statuses ?? []) ?: 'لم تُحدّد' }}.</li>
        @if($service->renewal_window_days !== null)<li>تسمح القاعدة المسجلة بالتجديد قبل الانتهاء بـ {{ $service->renewal_window_days }} يومًا أو بعده، مع استيفاء بقية الفحوص.</li>@endif
      @endif
      <li>عدم وجود مانع معتمد أو طلب قائم يمنع البدء.</li>
    </ul></details>
    <div class="card"><h2>اعتماد الخدمة</h2><p>{{ $service->rules_approved ? 'بيانات الخدمة معتمدة وفق المرجع المسجل في المنصة.' : 'بيانات الخدمة وقواعدها بانتظار اعتماد الجهة المختصة.' }}</p></div>
  </div>
  <aside><div class="card">
    <h2>معلومات الخدمة</h2>
    <p>الحالة: {{ $service->is_active ? 'مفعّلة' : 'غير مفعّلة' }}</p>
    <p>الرسوم: {{ $service->fee !== null ? number_format((float) $service->fee, fmod((float) $service->fee, 1) == 0.0 ? 0 : 2).' '.$service->currency : 'لم تُحدّد' }}</p>
    <p>المدة التقديرية: {{ $service->estimated_duration ?? 'لم تُحدّد' }}</p>
    @auth
      @if(auth()->user()->role === 'citizen')
        @if($service->code === 'identity-first-issue' && $service->is_active && $service->rules_approved)
          <p>أكمل الاستمارة خطوة بخطوة، واحفظها كمسودة للعودة إليها لاحقًا.</p>
          <a class="btn btn-primary" href="{{ route('citizen.identity-card.index') }}">بدء الطلب أو استكمال مسودتي</a>
          <small>حفظ المسودة لا يعني قبول الطلب؛ تُراجع الشروط قبل الإرسال.</small>
        @elseif($service->code === 'passport-first-issue' && $service->is_active && $service->rules_approved && \App\Services\Registration\MockCivilSystems::enabled())
          <a class="btn btn-primary" href="{{ route('citizen.passport.create') }}">بدء طلب إصدار الجواز</a>
        @elseif($service->code === 'identity-renewal' && $service->is_active && $service->rules_approved)
          <p>اختر بطاقتك السابقة وحدّث العنوان وارفع الصورة الحديثة وصورة البطاقة. لا يُطلب شاهدان أو مصادقة عاقل للتجديد العادي.</p>
          <a class="btn btn-primary" href="{{ route('citizen.identity-renewal.start') }}">بدء التجديد أو استكمال مسودتي</a>
        @elseif($service->code === 'license-renewal' && $service->is_active && $service->rules_approved)
          <p>رحلة تجديد إلكترونية متكاملة: استرجاع تلقائي لبيانات الرخصة، التحقق من المخالفات المرورية والفحص الطبي الإلكتروني، اختيار مدة التجديد، والسداد عبر جيب أو جوالي.</p>
          <a class="btn btn-primary" href="{{ route('citizen.license-renewal.index') }}">بدء رحلة تجديد رخصة القيادة</a>
        @else
        @if($service->is_active && $service->rules_approved)<p><a class="btn btn-outline" href="{{ route('citizen.services.attachments.index', $service) }}">استكمال الصور والمرفقات</a></p>@endif
        @if($reasons)
          <div class="alert alert-danger" role="alert" style="display:flex;flex-direction:column;align-items:flex-start;gap:.45rem;margin-top:.75rem;"><h3 style="margin:0;font-size:1rem;">لا يمكنك بدء الخدمة حاليًا</h3><ul style="margin:0;padding-inline-start:1.2rem;">@foreach($reasons as $reason)<li>{{ $reason }}</li>@endforeach</ul></div>
          <a href="{{ route('citizen.dashboard') }}">مراجعة بياناتي</a>
        @else
          <form method="POST" action="{{ route('citizen.services.start', $service) }}">@csrf<button type="submit" class="btn btn-primary btn-block">بدء الخدمة</button></form>
        @endif
        @endif
      @else
        <div class="alert alert-info" role="status">أنت تتصفح بحساب {{ auth()->user()->role === 'admin' ? 'مدير النظام' : 'موظف' }}. تقديم الطلب متاح من حساب المواطن.</div>
        <a class="btn btn-outline" href="{{ route(auth()->user()->role.'.dashboard') }}">العودة إلى لوحة العمل</a>
        @if(auth()->user()->role === 'admin')<a class="btn btn-outline" href="{{ route('admin.services.edit', $service) }}">إعداد الخدمة</a>@endif
      @endif
    @else
      @if($service->is_active)
        @php
          $guestRedirect = match ($service->code) {
              'identity-first-issue' => route('citizen.identity-card.start'),
              'license-renewal' => route('citizen.license-renewal.index'),
              default => '/citizen/applications/new?service='.$service->code,
          };
        @endphp
        <a class="btn btn-primary" href="{{ route('login', ['redirect' => $guestRedirect]) }}">تسجيل الدخول لبدء الطلب</a>
      @endif
    @endauth
  </div></aside>
</div></div></section>
@if(isset($report))<section class="section"><div class="container">@include('components.requirements-result', ['requirementsResult' => $report->toArray()])</div></section>@endif
@if($service->document_type === 'identity')
<section class="section"><div class="container"><div class="card">
  <h2>دليل وثائق السجل المدني</h2>
  <p>للاطلاع على المتطلبات الإرشادية الكاملة لخدمات البطاقة الشخصية وبقية وثائق السجل المدني في صفحة مستقلة:</p>
  <a class="btn btn-outline" href="{{ route('services.civil-registry.guide', 'identity') }}">عرض دليل البطاقة الشخصية</a>
</div></div></section>
@endif
@endsection
