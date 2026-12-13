@extends('layouts.public')
@section('title','حسابي وطلباتي')
@section('content')
<x-workspace-dashboard dashboard-role="citizen">
@php
  $citizenShortName = implode(' ', array_slice(preg_split('/\s+/u', trim(auth()->user()->name), -1, PREG_SPLIT_NO_EMPTY), 0, 2));
@endphp
<x-workspace-heading title="مرحبًا، {{ $citizenShortName }}" role-label="مساحة المواطن" description="تابع معاملاتك واستكمل المطلوب منك من مكان واحد." />
@include('operations.messages')
@php
  $citizen = auth()->user();
  $latestForm = $citizen->identityCardForms()->latest('id')->first();
  $formData = is_array($latestForm?->data) ? $latestForm->data : [];
  $civilPerson = $citizen->mock_person_id && \App\Services\Registration\MockCivilSystems::enabled()
      ? \Illuminate\Support\Facades\DB::table('mock_civil_persons')->find($citizen->mock_person_id)
      : null;
  $civilPerson = $civilPerson && $citizen->matchesSimulationRecord($civilPerson) ? $civilPerson : null;
  $photoUrl = $civilPerson && app(\App\Services\Registration\MockPortraits::class)->viewableImage($civilPerson)
      ? route('profile.portrait')
      : null;
  $enteredFields = array_filter([
      'الاسم الكامل' => $citizen->name,
      'اسم المستخدم' => $citizen->username,
      'الرقم الوطني' => $citizen->nationalIdentity(),
      'رقم شهادة الميلاد' => $citizen->birth_certificate_number,
      'البريد الإلكتروني' => $citizen->email,
      'رقم الهاتف' => $citizen->phone,
      'حالة الحساب' => $citizen->accountStatusLabel(),
      'تاريخ الميلاد' => $civilPerson?->birth_date ?? $formData['birth_date'] ?? null,
      'مكان الميلاد' => $civilPerson?->birth_place ?? $formData['birth_place'] ?? null,
      'المحافظة' => $formData['governorate'] ?? null,
      'المديرية' => $formData['district'] ?? null,
      'العنوان' => $formData['address'] ?? null,
      'المهنة' => $formData['occupation'] ?? null,
  ], fn ($val) => filled($val));
@endphp
<article class="card ops-card" aria-label="الصورة والبيانات الشخصية">
  <div style="display:flex;flex-wrap:wrap;align-items:center;gap:1rem;margin-bottom:1rem;">
    <div style="width:76px;height:76px;border-radius:12px;border:2px solid var(--primary-gold);background:var(--primary-cyan-light);color:var(--primary-cyan-hover);display:inline-flex;align-items:center;justify-content:center;overflow:hidden;font-size:1.75rem;font-weight:800;">
      @if($photoUrl)
        <img src="{{ $photoUrl }}" alt="الصورة الشخصية للمواطن {{ $citizen->name }}" style="width:100%;height:100%;object-fit:cover;">
      @else
        <span aria-hidden="true">{{ mb_substr(trim((string) $citizen->name), 0, 1) ?: 'م' }}</span>
      @endif
    </div>
    <div>
      <h2 style="margin:0 0 .25rem;">{{ $citizen->name }}</h2>
      <p style="margin:0;">{{ $citizen->accountStatusLabel() }}</p>
      @if(!$citizen->hasActivatedIdentity())<p style="margin:.25rem 0 0;"><a href="{{ route('citizen.account.status') }}">اختر «تفعيل حسابي» لاستكمال الإجراء المناسب لحالة هويتك.</a></p>@endif
    </div>
  </div>
  <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:.75rem;margin:0;">
    @foreach($enteredFields as $label => $value)
      <div style="padding:.5rem .75rem;border:1px solid var(--border-light);border-radius:6px;">
        <dt style="font-size:.78rem;color:var(--text-secondary);">{{ $label }}</dt>
        <dd style="margin:0;font-weight:700;overflow-wrap:anywhere;"><bdi>{{ $value }}</bdi></dd>
      </div>
    @endforeach
  </dl>
</article>
<x-workspace-quick-links title="خدمات حسابي والمنصة" :items="array_values(array_filter([
    ['label' => 'بدء خدمة جديدة', 'description' => 'تقديم طلب في أي من القطاعات الحكومية.', 'route' => 'citizen.applications.create'],
    ['label' => 'الخدمات الإلكترونية الشاملة', 'description' => 'الأحوال المدنية والجوازات والمرور.', 'route' => 'e-services.index'],
    \App\Services\LostCardWorkflow::enabled() ? ['label' => 'فقدت بطاقتي', 'description' => 'تقديم بلاغ فقدان وطلب بدل فاقد.', 'route' => 'citizen.lost-cards.index'] : null,
    ['label' => 'طلباتي', 'description' => 'متابعة الحالات واستكمال النواقص.', 'route' => 'citizen.applications.index'],
    ['label' => 'بياناتي', 'description' => 'مراجعة بيانات الحساب المسجلة.', 'route' => 'citizen.data'],
    ['label' => 'مواعيدي', 'description' => 'عرض المواعيد والحجوزات الخاصة بك.', 'route' => 'citizen.appointments.index'],
    ['label' => 'وثائقي', 'description' => 'استعراض الوثائق المسجلة لحسابك.', 'route' => 'citizen.documents.index'],
    ['label' => 'الوثائق الرقمية QR', 'description' => 'بطاقات رقمية للوثائق مع رمز تحقق QR.', 'route' => 'citizen.digital-documents'],
    ['label' => 'التقارير الرسمية', 'description' => 'ملخص موثق لحسابك ووثائقك وطلباتك.', 'route' => 'citizen.reports'],
    ['label' => 'التابعين والأسرة', 'description' => 'إضافة التابعين واستعراض السجل العائلي.', 'route' => 'citizen.family'],
    ['label' => 'المركبات والمخالفات', 'description' => 'المركبات ورخص القيادة والمخالفات والقيود.', 'route' => 'citizen.vehicles'],
    ['label' => 'الإشعارات', 'description' => 'متابعة التحديثات المرتبطة بطلباتك.', 'route' => 'citizen.notifications.index'],
    ['label' => 'تفعيل الحساب', 'description' => 'عرض حالة التفعيل والإجراء المناسب.', 'route' => 'citizen.account.status'],
    ['label' => 'التحقق من الوثائق', 'description' => 'التحقق الإلكتروني برقم الوثيقة أو الرمز.', 'route' => 'public.verify'],
]))" />
<div class="ops-grid" aria-label="ملخص حسابي">@foreach($metrics as $label=>$value)<article class="ops-metric"><strong>{{ $value }}</strong><p>{{ $label }}</p></article>@endforeach</div>
@if(isset($expiringDocuments) && $expiringDocuments->isNotEmpty())
<article class="card ops-card">
  <h2>تنبيه: وثائق اقترب تاريخ انتهائها</h2>
  <ul>
    @foreach($expiringDocuments as $expDoc)
      <li><strong>{{ $expDoc->document_type }}</strong> (<span dir="ltr">{{ $expDoc->document_number }}</span>) — ينتهي في: {{ $expDoc->expires_at?->format('Y-m-d') }}</li>
    @endforeach
  </ul>
</article>
@endif
@if(isset($unreadNotifications) && $unreadNotifications->isNotEmpty())
<article class="card ops-card">
  <h2>أحدث التنبيهات غير المقروءة</h2>
  <ul>
    @foreach($unreadNotifications as $notif)
      <li><strong>{{ $notif->data['title'] ?? 'إشعار جديد' }}:</strong> {{ $notif->data['body'] ?? '' }}</li>
    @endforeach
  </ul>
  <p style="margin-top:.5rem;"><a href="{{ route('citizen.notifications.index') }}">عرض كل الإشعارات</a></p>
</article>
@endif
<article class="card ops-card">
    <h2>أحدث معاملاتي</h2>
    <p class="ops-help">ابدأ بالطلبات التي تحتاج استكمال بيانات أو مستندات.</p>
    <div class="ops-table-wrap" tabindex="0" role="region" aria-label="جدول الطلبات، قابل للتمرير أفقيًا">
        <table>
            <thead>
                <tr>
                    <th scope="col">المرجع الداخلي</th>
                    <th scope="col">الحالة</th>
                    <th scope="col">الإجراء</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentApplications as $application)
                <tr>
                    <td><bdi>{{ $application->reference }}</bdi></td>
                    <td><span class="ops-status">{{ $application->statusLabel() }}</span></td>
                    <td>
                        @if($application->service_code === 'identity-first-issue')
                            @if($application->status === 'requires_correction' && $application->identityCardForm)
                                <a href="{{ route('citizen.identity-card.show', $application->identityCardForm) }}">استكمال الاستمارة</a>
                            @else
                                <a href="{{ route('citizen.notifications.index') }}">الإشعارات</a>
                            @endif
                        @elseif($application->service_code === 'passport-first-issue' && $application->passportApplication)
                            <a href="{{ route('citizen.passport.show', $application->passportApplication) }}">تفاصيل طلب الجواز</a>
                        @elseif($application->status==='requires_correction')
                            <a href="{{ route('citizen.applications.show',$application->id) }}">استكمال المطلوب</a>
                        @else
                            <button type="button" class="btn btn-outline" style="font-size:.82rem;padding:.25rem .6rem;" data-open-payment-modal="{{ $application->id }}">تفاصيل الطلب</button>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="3" class="ops-empty">
                        <div class="empty-state empty-state--first-use">
                            <span class="empty-state-icon" aria-hidden="true">📋</span>
                            <p class="empty-state-text">لم تقدم طلبات بعد.</p>
                            <a href="{{ route('citizen.applications.create') }}" class="btn btn-primary empty-state-action">بدء خدمة جديدة</a>
                            <p class="empty-state-hint">اختر خدمة من قائمة الحساب وراجع متطلباتها قبل البدء.</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</article>
<article class="card ops-card"><h2>خطوات إنجاز معاملتك</h2><ol class="workspace-steps"><li>راجع بيانات حسابك ومتطلبات الخدمة.</li><li>عبئ الطلب وأرفق المستندات ثم أرسله.</li><li>تابع الإشعارات لاستكمال أي نواقص أو موعد مطلوب.</li></ol><p class="ops-help">الوثائق الداخلية التجريبية لا تعد وثائق حكومية نافذة.</p></article>
</x-workspace-dashboard>
@endsection
