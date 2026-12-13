@extends('postal.layout')
@section('title', 'دخول محصل البريد التجريبي')
@section('content')
<section class="postal-card">
    <h2>دخول موظف التحصيل</h2>
    <form method="POST" action="{{ route('postal.login.store') }}" data-validate>
        @csrf
        <div class="form-group">
            <label for="username" class="form-label">اسم المستخدم البريدي</label>
            <input class="form-control" id="username" name="username" dir="ltr" value="{{ old('username') }}" maxlength="80" autocomplete="username" required aria-describedby="username-hint" @error('username') aria-invalid="true" @enderror>
            <p id="username-hint" class="form-hint">اسم المستخدم الذي عينه مدير النظام</p>
            @error('username')
            <p class="form-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-group">
            <label for="password" class="form-label">كلمة المرور</label>
            <input class="form-control" type="password" id="password" name="password" maxlength="72" autocomplete="current-password" required aria-describedby="password-hint" @error('password') aria-invalid="true" @enderror>
            <p id="password-hint" class="form-hint">كلمة مرور حسابك البريدي</p>
            @error('password')
            <p class="form-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%; min-height:44px;">تسجيل الدخول</button>
    </form>
    @if(session('status'))
        <p class="alert alert-success" role="status">{{ session('status') }}</p>
    @endif
    <p class="postal-help">استخدم حساب البريد التجريبي الذي أنشأه مدير النظام.</p>
</section>
@endsection
