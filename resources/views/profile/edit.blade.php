@extends('layouts.public')
@section('title', 'الملف الشخصي - منصة الإصدار الآلي')
@section('content')
@php
  $isCitizen = $user->role === 'citizen';
  $displayName = $civilRecord?->name ?? $user->name;
  $profileKind = match ($user->role) {
    'citizen' => 'الملف الشخصي للمواطن',
    'employee' => 'الملف الشخصي للموظف',
    'admin' => 'الملف الشخصي للمدير',
    default => 'الملف الشخصي',
  };
@endphp
<section class="section">
  <div class="gov-container">
    <div class="card gov-front-form citizen-profile">
      <div class="citizen-profile-header">
        @if($hasPortrait)
          <img class="citizen-profile-photo" src="{{ route('profile.portrait') }}" width="128" height="128" alt="الصورة الشخصية لـ {{ $displayName }}">
        @else
          <span class="citizen-profile-photo citizen-profile-placeholder" aria-hidden="true"><x-icon name="user" /></span>
          <p class="citizen-profile-photo-caption">لا توجد صورة شخصية</p>
        @endif
        <h1>{{ $displayName }}</h1>
        <p class="citizen-profile-kind">{{ $profileKind }}</p>
      </div>
      @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
      @endif
      @if($errors->any())
        <div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
      @endif

      <form method="POST" action="{{ route($isCitizen ? 'citizen.contact.update' : 'profile.update') }}">
        @csrf
        @method('PATCH')
        <section class="citizen-profile-section" aria-labelledby="profile-basics">
          <h2 id="profile-basics"><x-icon name="user" /> البيانات الأساسية</h2>
          <dl class="citizen-profile-details">
            @if($isCitizen)
              <dt>الاسم الكامل</dt><dd>{{ $displayName }}</dd>
            @else
              <dt><label for="profile-name">الاسم الكامل</label></dt>
              <dd class="citizen-profile-input"><input class="form-control" id="profile-name" name="name" value="{{ old('name', $user->name) }}" maxlength="100" autocomplete="name" required></dd>
              <dt>اسم المستخدم</dt><dd><bdi>{{ $user->username ?: 'غير مسجل' }}</bdi></dd>
            @endif
            <dt>الرقم الوطني</dt><dd><bdi>{{ ($civilRecord ? $civilRecord->national_id : $user->nationalIdentity()) ?: 'غير مسجل' }}</bdi></dd>
            @if($isCitizen && $user->residency_number)
              <dt>رقم الإقامة (تجريبي)</dt><dd><bdi>{{ $user->residency_number }}</bdi></dd>
            @endif
            @if($civilRecord)
              @foreach(['birth_date' => 'تاريخ الميلاد', 'birth_place' => 'مكان الميلاد', 'father_name' => 'اسم الأب', 'mother_name' => 'اسم الأم'] as $field => $label)
                <dt>{{ $label }}</dt><dd>{{ $civilRecord->{$field} ?: 'غير مسجل' }}</dd>
              @endforeach
            @endif
            @if($isCitizen)
              <dt>الجنسية</dt><dd>{{ $user->nationality ?: 'غير مسجل' }}</dd>
            @endif
          </dl>
        </section>

        <section class="citizen-profile-section citizen-profile-contact" aria-labelledby="profile-contact">
          <h2 id="profile-contact"><x-icon name="phone" /> {{ $isCitizen ? 'بيانات التواصل والعنوان' : 'بيانات التواصل' }}</h2>
          <div class="form-group">
            <label class="form-label" for="profile-email">البريد الإلكتروني</label>
            <input class="form-control" type="email" id="profile-email" name="email" value="{{ old('email', $user->email) }}" maxlength="255" autocomplete="email" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="profile-phone">رقم الهاتف</label>
            <input class="form-control" type="tel" id="profile-phone" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="30" autocomplete="tel" dir="ltr">
          </div>
          @if($isCitizen)
            <div class="form-group">
              <label class="form-label" for="profile-address">العنوان الوطني</label>
              <input class="form-control" type="text" id="profile-address" name="national_address" value="{{ old('national_address', $user->national_address) }}" maxlength="255" placeholder="المحافظة - المديرية - الحي - الشارع">
            </div>
          @endif
        </section>
        <div class="citizen-profile-actions">
          <button class="btn btn-primary" type="submit">{{ $isCitizen ? 'حفظ بيانات التواصل' : 'حفظ التغييرات' }}</button>
          <a class="btn btn-outline" href="{{ route($user->role.'.dashboard') }}">لوحة التحكم</a>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection
