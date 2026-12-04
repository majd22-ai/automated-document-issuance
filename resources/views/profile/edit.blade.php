@extends('layouts.public')
@section('title', 'الملف الشخصي - منصة الإصدار الآلي')
@section('content')
<section class="section">
  <div class="gov-container">
    <div class="card gov-front-form">
      <h2>الملف الشخصي</h2>
      @if($user->role === 'citizen')
        <p>{{ $civilRecord ? 'البيانات الأساسية من السجل المدني التجريبي للعرض، ويمكنك تحديث بيانات التواصل والعنوان الوطني.' : 'بيانات الهوية للعرض، ويمكنك تحديث رقم الهاتف والبريد الإلكتروني والجنسية والعنوان الوطني.' }}</p>
        @if(session('status'))
          <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        @if($errors->any())
          <div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <dl class="form-group">
          <dt>الاسم الكامل</dt><dd>{{ $civilRecord?->name ?? $user->name }}</dd>
          <dt>الرقم الوطني</dt><dd><bdi>{{ ($civilRecord ? $civilRecord->national_id : $user->nationalIdentity()) ?: 'غير مسجل' }}</bdi></dd>
          @if($user->residency_number)
            <dt>رقم الإقامة (تجريبي)</dt><dd><bdi>{{ $user->residency_number }}</bdi></dd>
          @endif
          @if($civilRecord)
            @foreach(['birth_date' => 'تاريخ الميلاد', 'birth_place' => 'مكان الميلاد', 'father_name' => 'اسم الأب', 'mother_name' => 'اسم الأم'] as $field => $label)
              <dt>{{ $label }}</dt><dd>{{ $civilRecord->{$field} ?: 'غير مسجل' }}</dd>
            @endforeach
          @endif
          <dt>الجنسية</dt><dd>{{ $user->nationality ?: 'يمني' }}</dd>
          <dt>العنوان الوطني</dt><dd>{{ $user->national_address ?: 'غير مسجل' }}</dd>
        </dl>
        <form method="POST" action="{{ route('citizen.contact.update') }}">
          @csrf
          @method('PATCH')
          <div class="form-group">
            <label class="form-label" for="cit-email">البريد الإلكتروني</label>
            <input class="form-control" type="email" id="cit-email" name="email" value="{{ old('email', $user->email) }}" maxlength="255" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="cit-phone">رقم الهاتف</label>
            <input class="form-control" type="tel" id="cit-phone" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="30" dir="ltr">
          </div>
          <div class="form-group">
            <label class="form-label" for="cit-nat">الجنسية</label>
            <input class="form-control" type="text" id="cit-nat" name="nationality" value="{{ old('nationality', $user->nationality ?? 'يمني') }}" maxlength="100">
          </div>
          <div class="form-group">
            <label class="form-label" for="cit-addr">العنوان الوطني</label>
            <input class="form-control" type="text" id="cit-addr" name="national_address" value="{{ old('national_address', $user->national_address) }}" maxlength="255" placeholder="المحافظة - المديرية - الحي - الشارع">
          </div>
          <button class="btn btn-primary" type="submit">حفظ بيانات التواصل</button>
          <a class="btn btn-outline" href="{{ route('citizen.dashboard') }}">لوحة التحكم</a>
        </form>
      @else
      <p>يمكنك تحديث اسمك وبريدك الإلكتروني ورقم هاتفك.</p>
      @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
      @endif
      @if($errors->any())
        <div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
      @endif
      <form method="POST" action="{{ route('profile.update') }}">
        @csrf
        @method('PATCH')
        <div class="form-group">
          <label class="form-label" for="profile-name">الاسم الكامل</label>
          <input class="form-control" id="profile-name" name="name" value="{{ old('name', $user->name) }}" maxlength="100" autocomplete="name" required>
        </div>
        <div class="form-group">
          <label class="form-label" for="profile-email">البريد الإلكتروني</label>
          <input class="form-control" type="email" id="profile-email" name="email" value="{{ old('email', $user->email) }}" maxlength="255" autocomplete="email" required>
        </div>
        <div class="form-group">
          <label class="form-label" for="profile-phone">رقم الهاتف (اختياري)</label>
          <input class="form-control" type="tel" id="profile-phone" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="30" autocomplete="tel" dir="ltr">
        </div>
        <p>اسم المستخدم: {{ $user->username ?? 'غير مسجل' }}</p>
        <p>رقم الهوية: {{ $user->nationalIdentity() ?? 'غير مسجل' }}</p>
        <button class="btn btn-primary" type="submit">حفظ التغييرات</button>
        <a class="btn btn-outline" href="{{ route(auth()->user()->role.'.dashboard') }}">لوحة التحكم</a>
      </form>
      @endif
    </div>
  </div>
</section>
@endsection
