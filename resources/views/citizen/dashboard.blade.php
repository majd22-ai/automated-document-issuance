@extends('layouts.public')
@section('title', 'لوحة المعلومات - حسابي')
@section('content')
@include('components.absher-portal')

@php
  $citizen = auth()->user();
  $latestForm = $citizen->identityCardForms()->latest('id')->first();
  $formData = is_array($latestForm?->data) ? $latestForm->data : [];

  $photoAttachment = $citizen->attachments()
      ->where('mime_type', 'like', 'image/%')
      ->where(function ($q) {
          $q->where('slot_key', 'like', '%photo%')
            ->orWhere('slot_key', 'like', '%portrait%')
            ->orWhere('document_code', 'like', '%photo%')
            ->orWhere('kind', 'like', '%photo%');
      })
      ->latest('id')
      ->first()
      ?? $citizen->attachments()->where('mime_type', 'like', 'image/%')->latest('id')->first();

  $activationEvidence = is_array($citizen->activationRequest?->evidence) ? $citizen->activationRequest->evidence : [];
  $photoUrl = null;
  if ($photoAttachment) {
      $photoUrl = route('attachments.preview', $photoAttachment);
  } elseif (!empty($activationEvidence['portrait']['path'])) {
      $photoUrl = route('account-activation.image', [$citizen, 'portrait']);
  } elseif ($citizen->mock_person_id) {
      $photoUrl = route('mock-activation.image', [$citizen, 'portrait']);
  }

  $firstLetter = mb_substr(trim((string) $citizen->name), 0, 1) ?: 'م';

  $enteredFields = array_filter([
      'الاسم الكامل' => $citizen->name,
      'اسم المستخدم' => $citizen->username,
      'الرقم الوطني' => $citizen->nationalIdentity(),
      'رقم شهادة الميلاد' => $citizen->birth_certificate_number,
      'البريد الإلكتروني' => $citizen->email,
      'رقم الهاتف' => $citizen->phone,
      'حالة الحساب' => $citizen->accountStatusLabel(),
      'المعرّف الرقمي' => $citizen->digital_account_id ?? $citizen->id,
      'اسم الأب' => $formData['father_name'] ?? null,
      'اسم الجد' => $formData['grandfather_name'] ?? null,
      'اللقب' => $formData['surname'] ?? null,
      'اسم الأم' => $formData['mother_name'] ?? null,
      'تاريخ الميلاد' => $formData['birth_date'] ?? null,
      'مكان الميلاد' => $formData['birth_place'] ?? null,
      'الجنس' => $formData['gender'] ?? null,
      'الحالة الاجتماعية' => $formData['marital_status'] ?? null,
      'المهنة' => $formData['occupation'] ?? null,
      'فصيلة الدم' => $formData['blood_type'] ?? null,
      'المحافظة' => $formData['governorate'] ?? null,
      'المديرية' => $formData['district'] ?? null,
      'العنوان' => $formData['address'] ?? null,
      'تاريخ التسجيل' => $citizen->created_at?->format('Y-m-d'),
      'آخر تسجيل دخول' => $citizen->last_login_at?->format('Y-m-d H:i'),
  ], fn ($val) => filled($val));
@endphp

<section class="ab-portal" style="padding-top:0">
  @include('operations.messages')

  <article class="ab-profile-card" aria-label="البيانات الشخصية والصورة">
    <div class="ab-profile-header">
      <div class="ab-profile-identity">
        <div class="ab-profile-photo">
          @if($photoUrl)
            <img src="{{ $photoUrl }}" alt="الصورة الشخصية للمواطن {{ $citizen->name }}">
          @else
            <span aria-hidden="true">{{ $firstLetter }}</span>
          @endif
        </div>
        <div class="ab-profile-meta">
          <h2>{{ $citizen->name }}</h2>
          <p>{{ $citizen->nationalIdentity() ? 'الرقم الوطني: ' . $citizen->nationalIdentity() : 'حساب مواطن مسجل في البوابة الوطنية' }}</p>
        </div>
      </div>

      <div style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;">
        <span class="ab-profile-badge">{{ $citizen->accountStatusLabel() }}</span>
        <a href="{{ route('profile.edit') }}" class="btn btn-outline">تعديل البيانات</a>
      </div>
    </div>

    @if(!$citizen->hasActivatedIdentity())
      <p style="margin-bottom:1rem;"><a href="{{ route('citizen.account.status') }}">انتقل إلى تفعيل حسابي لاستكمال الإجراء المطلوب.</a></p>
    @endif
    <div class="ab-profile-grid">
      @foreach($enteredFields as $label => $value)
        <div class="ab-profile-field">
          <span>{{ $label }}</span>
          <strong>{{ $value }}</strong>
        </div>
      @endforeach
    </div>
  </article>

  <div class="ops-grid" aria-label="ملخص حسابي" style="margin-bottom:1.25rem">
    @foreach($metrics as $label => $value)
      <article class="ops-metric">
        <strong>{{ $value }}</strong>
        <p>{{ $label }}</p>
      </article>
    @endforeach
  </div>

  <article class="card ops-card">
    <h2>أحدث معاملاتي</h2>
    <p class="ops-help">تابع حالة طلباتك أو استكمل المطلوب مباشرة.</p>
    <div class="ops-table-wrap">
      <table>
        <thead>
          <tr>
            <th>المرجع الداخلي</th>
            <th>الحالة</th>
            <th>الإجراء</th>
          </tr>
        </thead>
        <tbody>
          @forelse($recentApplications as $application)
            <tr>
              <td>{{ $application->reference }}</td>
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
                @elseif($application->status === 'requires_correction')
                  <a href="{{ route('citizen.applications.show', $application->id) }}">استكمال المطلوب</a>
                @else
                  <a href="{{ route('citizen.applications.show', $application->id) }}">تفاصيل الطلب</a>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="3" class="ops-empty">لم تقدم طلبات بعد. اختر أي خدمة من البطاقات أعلاه للبدء.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </article>
</section>
@endsection
