@extends('layouts.auth')

@section('title', 'تسجيل الدخول - منصة الإصدار الآلي')

@section('content')
<div class="auth-wrapper">
  <div class="auth-card">

    <div class="auth-logo">
      <img class="auth-platform-logo" src="{{ asset('assets/images/logos/unified-issuance-logo.webp') }}" alt="شعار مركز الإصدار الآلي الموحد">
      <h1 style="font-size:22px;font-weight:800;color:#20313e;margin-bottom:6px;">تسجيل الدخول</h1>
      <p>أدخل بيانات حسابك للوصول إلى خدمات المنصة</p>
    </div>

    @if ($errors->any())
      <div class="alert alert-danger" role="alert">
        {{ $errors->first() }}
      </div>
    @endif
    @if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    @if(session('mock_account_id'))<p>احتفظ بمعرّف حسابك الرقمي الداخلي لتسجيل الدخول: <bdi>{{ session('mock_account_id') }}</bdi></p>@endif
    @if(session('generated_username'))<div class="alert alert-info"><p>اسم المستخدم الخاص بك: <strong dir="ltr">{{ session('generated_username') }}</strong></p><p>احتفظ به واستخدمه مع كلمة المرور لتسجيل الدخول بدلًا من الرقم الوطني.</p></div>@endif

    <form method="POST" action="{{ url('/login') }}" class="auth-form" data-validate>
      @csrf

      {{-- Preserve redirect target --}}
      @if(request('redirect'))
        <input type="hidden" name="redirect" value="{{ request('redirect') }}">
      @endif

      <div class="form-group">
        <label class="form-label" for="identifier">مُعرّف الدخول</label>
        <input
          type="text"
          id="identifier"
          name="identifier"
          class="form-control @error('identifier') is-invalid @enderror"
          value="{{ old('identifier') }}"
          autocomplete="username"
          placeholder="الرقم الوطني (أو اسم المستخدم لمن لا يملك بطاقة)"
          required
        >
        <small style="display:block;margin-top:4px;color:var(--text-muted);font-size:12px;">المواطن الذي يمتلك بطاقة شخصية يسجّل الدخول بالرقم الوطني فقط، ومن لا يملك بطاقة يسجّل باسم المستخدم.</small>
      </div>

      <div class="form-group">
        <label class="form-label" for="password">كلمة المرور</label>
        <input
          type="password"
          id="password"
          name="password"
          class="form-control"
          autocomplete="current-password"
          required
        >
      </div>

      <div class="form-group" style="display:flex; align-items:center; gap:8px;">
        <input type="checkbox" id="remember" name="remember" value="1" style="width:auto;">
        <label for="remember" style="font-size:14px; margin:0;">تذكرني</label>
      </div>

      <button type="submit" class="btn btn-primary btn-block btn-lg">دخول</button>
    </form>

    <div class="auth-links">
      <a href="{{ url('/register') }}">إنشاء حساب جديد</a>
      <a href="{{ url('/forgot-password') }}">نسيت كلمة المرور؟</a>
    </div>

  </div>
</div>
@endsection
