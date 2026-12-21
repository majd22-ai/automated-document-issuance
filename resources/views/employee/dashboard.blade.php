@extends('layouts.public')
@section('title','مساحة عمل الموظف')
@section('content')
<x-workspace-dashboard dashboard-role="employee">
@php
  $employee = auth()->user();
  $residenceOnly = \App\Models\NeighborhoodOfficial::residenceOnly($employee);
  $visibleModules = array_values(array_filter($modules, fn ($item) =>
        (!$residenceOnly || in_array($item['route'], ['employee.dashboard', 'employee.notifications.index', 'employee.neighborhood-attestations.index'], true))
        && ($item['key'] !== 'slots' || $employee->can('manage', \App\Models\AppointmentSlot::class))
        && ($item['key'] !== 'residence' || \App\Services\IdentityAttestations::enabled())
    ));
  $workModules = array_values(array_filter($visibleModules, fn ($item) => $item['key'] !== 'dashboard'));
  $operationalSections = app(\App\Services\Workspace\EmployeeWorkspace::class)->operationalSections($employee, $visibleModules, $sectionCounts ?? []);
  $employeeShortName = implode(' ', array_slice(preg_split('/\s+/u', trim(auth()->user()->name), -1, PREG_SPLIT_NO_EMPTY), 0, 2));
@endphp
<x-workspace-heading title="مرحبًا، {{ $employeeShortName }}" role-label="مساحة الموظف" description="تعرض هذه المساحة المهام والخدمات التي فوضك بها مدير النظام فقط." />
@include('operations.messages')
@if(!$residenceOnly)
@php
  $assignedLinks = [];
  foreach ($assigned as $application) {
    if ($employee->can('viewReview', $application)) {
      $assignedLinks[] = ['application' => $application, 'review' => true];
    } elseif ($employee->can('track', $application)) {
      $assignedLinks[] = ['application' => $application, 'review' => false];
    }
  }
@endphp
<section class="card ops-card" aria-labelledby="employee-assigned-heading">
  <h2 id="employee-assigned-heading">طلباتي المسندة</h2>
  @if($assignedLinks !== [])
    <div class="ops-table-wrap" tabindex="0" role="region" aria-labelledby="employee-assigned-heading">
      <table>
        <thead>
          <tr>
            <th scope="col">المرجع الداخلي</th>
            <th scope="col">الخدمة</th>
            <th scope="col">الحالة</th>
            <th scope="col">الإجراء</th>
          </tr>
        </thead>
        <tbody>
          @foreach($assignedLinks as ['application' => $application, 'review' => $canReview])
            <tr>
              <td><bdi>{{ $application->reference }}</bdi></td>
              <td>{{ $application->service?->name }}</td>
              <td><span class="ops-status">{{ $application->statusLabel() }}</span></td>
              <td>
                @if($canReview)
                  <a class="btn btn-primary" href="{{ route('employee.applications.review', ['id' => $application->id, 'return_to' => 'dashboard']) }}" aria-label="فتح المراجعة للطلب {{ "\u{2068}".$application->reference."\u{2069}" }}">فتح المراجعة</a>
                @else
                  <a href="{{ route('employee.tracking.show', ['id' => $application->id, 'return_to' => 'dashboard']) }}" aria-label="متابعة الطلب {{ "\u{2068}".$application->reference."\u{2069}" }}">متابعة الطلب</a>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="ops-empty">
      <p>{{ $assigned->isEmpty() ? 'لا توجد طلبات مسندة إليك حاليًا' : 'لا توجد طلبات متاحة لك للمراجعة أو المتابعة ضمن أحدث الطلبات المسندة' }}</p>
      @if(collect($visibleModules)->contains('key', 'review'))
        <a class="btn btn-primary" href="{{ route('employee.applications.index', ['mine' => 1]) }}">عرض طلباتي في قائمة المراجعة</a>
      @endif
      @if(collect($visibleModules)->contains('key', 'tracking'))
        <a class="btn btn-outline" href="{{ route('employee.tracking.index') }}">متابعة المعاملات</a>
      @endif
    </div>
  @endif
</section>
@endif
@if($operationalSections !== [])
<x-employee-operational-hub title="الأقسام العملية" :sections="$operationalSections" />
@endif
@if($operationalSections === [])<div class="ops-empty"><h2>لا توجد مهام مفوضة حاليًا</h2><p>يحدد مدير النظام صلاحياتك قبل بدء العمل. يبقى ملفك الشخصي وإشعاراتك متاحين من الشريط العلوي.</p></div>@endif
@if(\App\Services\IdentityAttestations::enabled() && \App\Models\NeighborhoodOfficial::authorized($employee))
<article class="card ops-card workspace-notice"><h2>اختصاصك: اعتماد السكن في حيك</h2><p>تظهر طلبات الشهادات الموجهة إليك فقط في قسم «شهادات السكن». لا يمنح هذا الاختصاص الوصول إلى معاملات الموظفين الآخرين أو ملفاتهم.</p></article>
@endif
<div class="ops-grid" aria-label="ملخص العمل">
<article class="ops-metric"><strong>{{ count($operationalSections) }}</strong><p>أقسام عملية رئيسية متاحة</p></article>
<article class="ops-metric"><strong>{{ count($workModules) }}</strong><p>مهام فرعية مخوّلة</p></article>
<article class="ops-metric"><strong>{{ $grants->filter(fn($grant)=>collect(['can_review','can_approve','can_assign','can_issue','can_deliver','can_verify','can_activate'])->contains(fn($ability)=>(bool)$grant->{$ability}))->count() + ($passportGrantCount ?? 0) }}</strong><p>خدمات مفوضة</p></article>
</div>
@if($grants->isNotEmpty())
<article class="card ops-card" id="my-permissions"><h2>خدماتي وصلاحياتي</h2><p class="ops-help">هذه الصلاحيات للعرض فقط؛ تعديلها متاح لمدير النظام.</p><div class="ops-table-wrap"><table><thead><tr><th>الخدمة</th><th>المهام المسموحة</th></tr></thead><tbody>
@foreach($grants as $grant)@php($abilities=collect(['can_review'=>'المراجعة','can_approve'=>'الاعتماد','can_assign'=>'الإسناد','can_issue'=>'الإصدار','can_deliver'=>'التسليم','can_verify'=>'التحقق','can_activate'=>'تفعيل الحسابات'])->filter(fn($label,$key)=>(bool)$grant->{$key}))
@if($abilities->isNotEmpty())<tr><td>{{ $grant->service?->name }}</td><td>{{ $abilities->implode('، ') }}</td></tr>@endif
@endforeach
</tbody></table></div></article>@endif
<article class="card ops-card"><h2>كيف أبدأ؟</h2><ol class="workspace-steps"><li>اختر قسم عملك من قائمة مساحة العمل.</li><li>افتح الطلب المطلوب وراجع بياناته والمتطلبات المسموحة لك.</li><li>سجل الإجراء وسببه، ثم تأكد من رسالة نجاح الحفظ.</li></ol><p class="ops-help">تتجدد صلاحيات الوصول عند كل طلب. إذا تغير تفويضك فلن تتمكن من تنفيذ الإجراء القديم.</p></article>
</div>
</x-workspace-dashboard>
@endsection
