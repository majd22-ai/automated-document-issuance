<dl>
  <dt>الرقم المرجعي</dt><dd>{{ $application->reference }}</dd>
  <dt>الخدمة المسجلة وقت التقديم</dt><dd>{{ $application->service_name ?? $application->service_code }}</dd>
  <dt>نوع الطلب</dt><dd>{{ \App\Models\GovernmentService::OPERATIONS[$application->request_type] ?? 'غير متوفر للسجل السابق' }}</dd>
  <dt>الحالة</dt><dd>{{ $application->statusLabel() }}</dd>
  @if($application->identityCardForm)
  <dt>مرحلة استمارة البطاقة</dt><dd>{{ $application->identityCardForm->statusLabel() }}</dd>
  <dt>خطوة البصمة ومصدرها</dt><dd>{{ $application->identityCardForm->fingerprintStatusLabel() }}</dd>
  @if(auth()->user()->role === 'citizen')<dt>المصادقة والبيانات التفصيلية</dt><dd><a href="{{ route('citizen.identity-card.show', $application->identityCardForm) }}">فتح استمارة البطاقة وحالة المصادقة</a></dd>@endif
  @endif
  @if($application->issuedDocument?->birthCertificate)
    <dt>نموذج شهادة الميلاد</dt><dd><a href="{{ route(auth()->user()->role === 'employee' ? 'employee.documents.download' : 'citizen.documents.download', $application->issuedDocument->id) }}">تنزيل ملف PDF التجريبي</a></dd>
  @endif
  <dt>تاريخ التقديم</dt><dd>{{ $application->submitted_at?->format('Y-m-d H:i') ?? $application->created_at?->format('Y-m-d') ?? 'غير متوفر' }}</dd>
  @foreach($application->service_snapshot['application_fields'] ?? [] as $field)
    <dt>{{ $field['label'] }}</dt><dd>{{ $application->request_data[$field['key']] ?? 'غير مسجل' }}</dd>
  @endforeach
  @if($application->notes)<dt>الملاحظات</dt><dd>{{ $application->notes }}</dd>@endif
  @if($application->citizen_visible_reason)<dt>سبب الاستكمال أو الرفض المسموح بعرضه</dt><dd>{{ $application->citizen_visible_reason }}</dd>@endif
</dl>
@include('components.review-history')
@include('components.integration-status')
<div dir="rtl" style="display:flex;flex-wrap:wrap;align-items:center;gap:.5rem">
    @if($application->government_service_id)<a class="btn btn-primary" href="{{ route((auth()->user()->role==='employee'?'employee':'citizen').'.applications.operations',$application->id) }}">المواعيد والفحوصات والرسوم</a>@endif
    @can('viewVerification',$application)<a class="btn btn-outline" href="{{ route(auth()->user()->role==='citizen'?'citizen.verifications.show':'employee.verifications.show',$application->id) }}">حالة التحقق الإلكتروني ومصدره</a>@endcan
</div>
<h2>المرفقات المرتبطة بهذا الطلب</h2>
@include('components.attachment-list', ['attachments' => $application->attachments])
@if(auth()->user()->role === 'citizen' && $application->government_service_id && $application->service_code !== 'identity-first-issue')<p><a class="btn btn-outline" href="{{ route('citizen.applications.attachments.index', $application->id) }}">عرض وإدارة مرفقات الطلب</a></p>@endif
@if(auth()->user()->role === 'employee')<p><a href="{{ route('employee.attachments.index') }}">مراجعة المرفقات</a></p>@endif
@if($application->requirements_result)
  @include('components.requirements-result', ['requirementsResult' => $application->requirements_result])
@endif
@if($application->government_service_id)
  <form method="POST" action="{{ auth()->user()->role === 'citizen' ? route('citizen.applications.requirements.check', $application->id) : route('employee.applications.requirements.check', $application->id) }}">
    @csrf
    <button type="submit" class="btn btn-outline">إعادة التحقق من المتطلبات الحالية</button>
  </form>
@endif
@if($application->service_code === \App\Services\LostCardWorkflow::SERVICE && \App\Services\LostCardWorkflow::enabled())
    @php($loss = \App\Models\LostCardCase::where('application_id', $application->id)->with('police', 'notice')->first())
    @if($loss)
        <section>
            <h3>أدلة الفقد والنشر التجريبية</h3>
            <p>مرجع المتابعة <bdi>{{ $loss->reference }}</bdi> · البطاقة <bdi>{{ $loss->card_number }}</bdi></p>
            <p>بلاغ الشرطة <bdi>{{ $loss->police?->reference }}</bdi> · إعلان النشر <bdi>{{ $loss->notice?->reference }}</bdi></p>
            <p>العدد {{ $loss->notice?->issue_number }} · الصفحة {{ $loss->notice?->page_number }} · <bdi>{{ $loss->notice?->published_on }}</bdi></p>
            @if(app(\App\Services\LostCardWorkflow::class)->canOperate(auth()->user()))
                <a href="{{ route(auth()->user()->role.'.lost-cards.show', ['case' => $loss, 'tools' => 'lost-cards']) }}">فتح ملف البلاغ والنشر</a>
            @endif
        </section>
    @endif
@endif
