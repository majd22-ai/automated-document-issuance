@extends('layouts.auth')
@section('title', 'استعادة كلمة المرور - منصة الإصدار الآلي')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/local-password-recovery.css') }}?v={{ filemtime(public_path('css/local-password-recovery.css')) }}">
@endpush
@push('scripts')
<script src="{{ asset('js/local-password-recovery.js') }}?v={{ filemtime(public_path('js/local-password-recovery.js')) }}" defer></script>
@endpush
@section('content')
@php
  $localRecovery = \App\Services\Registration\LocalPasswordRecovery::enabled();
  $mailRecovery = \App\Services\Registration\MailPasswordRecovery::enabled();
  $preview = $localRecovery && session()->has('local_recovery_preview') ? json_decode(\Illuminate\Support\Facades\Crypt::decryptString(session()->pull('local_recovery_preview')), true) : null;
@endphp
<div class="auth-wrapper"><div class="auth-card">
  <div class="auth-logo">
    <img class="auth-platform-logo" src="{{ asset('assets/images/logos/unified-issuance-logo.webp') }}" alt="شعار مركز الإصدار الآلي الموحد">
    <h1 style="font-size:22px;font-weight:800;color:#20313e;margin-bottom:6px;">{{ $stage === 3 ? 'إنشاء كلمة مرور جديدة' : 'استعادة كلمة المرور' }}</h1>
    @if($localRecovery)
      <p>{{ $stage === 1 ? 'أدخل البريد الإلكتروني المسجّل في حسابك.' : ($stage === 2 ? 'أدخل رمز الاستعادة بعد نسخه من النافذة المحلية.' : 'اختر كلمة مرور جديدة وأكدها لإكمال الاستعادة.') }}</p>
    @elseif($mailRecovery)
      <p>أدخل البريد الإلكتروني المسجّل في حسابك لإرسال رابط استعادة كلمة المرور.</p>
    @endif
  </div>
  @if(session('status'))<div class="alert {{ ($localRecovery || $mailRecovery) ? 'alert-success' : 'alert-warning' }}" role="status">{{ session('status') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
  @if(!$localRecovery && !$mailRecovery)
    @unless(session('status'))<p>استعادة كلمة المرور عبر هذه الصفحة غير متاحة حاليًا.</p>@endunless
  @elseif($mailRecovery)
  <form data-field-errors method="POST" action="{{ route('password.email') }}" class="auth-form">@csrf
    <div class="form-group"><label class="form-label" for="email">البريد الإلكتروني</label><input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" autocomplete="email" required></div>
    <button type="submit" class="btn btn-primary btn-block btn-lg">إرسال رابط استعادة كلمة المرور</button>
  </form>
  @elseif($stage === 1)
  <form data-field-errors method="POST" action="{{ route('password.email') }}" class="auth-form">@csrf
    <div class="form-group"><label class="form-label" for="email">البريد الإلكتروني</label><input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" autocomplete="email" required></div>
    <button type="submit" class="btn btn-primary btn-block btn-lg">طلب رمز الاستعادة المحلي</button>
  </form>
  @elseif($stage === 2)
  <p class="recovery-email" dir="ltr">{{ $recoveryEmail }}</p>
  <form data-field-errors method="POST" action="{{ route('password.local.verify') }}" class="auth-form">@csrf
    <div class="form-group"><label class="form-label" for="recovery-code">رمز الاستعادة</label><input type="text" id="recovery-code" name="code" class="form-control" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6" dir="ltr" required></div>
    <p>الرمز صالح لعشر دقائق، وبحد أقصى خمس محاولات.</p>
    <button type="submit" class="btn btn-primary btn-block">التحقق والمتابعة</button>
  </form>
  @else
  <form data-field-errors method="POST" action="{{ route('password.local.complete') }}" class="auth-form">@csrf
    <input type="text" name="username" value="{{ $recoveryEmail }}" autocomplete="username" hidden aria-hidden="true" tabindex="-1">
    <div class="form-group"><label class="form-label" for="new-password">كلمة المرور الجديدة</label><input type="password" id="new-password" name="password" class="form-control" autocomplete="new-password" minlength="8" maxlength="255" required></div>
    <div class="form-group"><label class="form-label" for="new-password-confirmation">تأكيد كلمة المرور الجديدة</label><input type="password" id="new-password-confirmation" name="password_confirmation" class="form-control" autocomplete="new-password" minlength="8" maxlength="255" required></div>
    <p>ثماني خانات على الأقل، تتضمن حروفًا وأرقامًا ورمزًا.</p>
    <button type="submit" class="btn btn-primary btn-block">حفظ كلمة المرور والعودة لتسجيل الدخول</button>
  </form>
  @endif
  <div class="auth-links"><a href="{{ route('login') }}">العودة إلى تسجيل الدخول</a><a href="{{ route('register') }}">إنشاء حساب جديد</a></div>
</div></div>
@if($preview)
<dialog id="recovery-preview" class="recovery-preview" open aria-labelledby="recovery-preview-title" aria-describedby="recovery-preview-description">
  <button type="button" class="recovery-close" data-recovery-close aria-label="إغلاق نافذة رمز الاستعادة">×</button>
  <h2 id="recovery-preview-title">رمز الاستعادة المحلي</h2>
  <p id="recovery-preview-description">تجربة محلية فقط؛ لم تُرسل رسالة فعلية. انسخ الرمز، أغلق النافذة بعلامة ×، ثم أدخله للمتابعة إلى تعيين كلمة مرور جديدة.</p>
  <p>البريد الإلكتروني</p><p dir="ltr" class="recovery-email">{{ $preview['email'] }}</p>
  <label for="local-recovery-copy-code">رمز الاستعادة</label>
  <input id="local-recovery-copy-code" class="form-control recovery-copy-code" readonly dir="ltr" value="{{ $preview['code'] }}" autocomplete="off">
  <button type="button" class="btn btn-secondary btn-block" data-recovery-copy>نسخ الرمز</button>
  <p data-recovery-copy-status role="status" aria-live="polite"></p>
</dialog>
@endif
@endsection
