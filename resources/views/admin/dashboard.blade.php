@extends('layouts.public')
@section('title', 'لوحة الإدارة')
@section('content')
<section class="ops-section"><div class="container">
<div class="ops-page-head"><h1>إدارة المنصة</h1><p>مرحبًا {{ auth()->user()->name }}، اختر مساحة العمل لإدارة الحسابات والخدمات ومتابعة العمليات.</p></div>
@php
  $adminUser = auth()->user();
  $adminLetter = mb_substr(trim((string) $adminUser->name), 0, 1) ?: 'أ';
  $adminFields = array_filter([
      'الاسم الكامل' => $adminUser->name,
      'اسم المستخدم' => $adminUser->username,
      'المسمى الوظيفي' => $adminUser->job_title ?? 'مدير النظام',
      'الرقم الوظيفي' => $adminUser->employee_number,
      'البريد الإلكتروني' => $adminUser->email,
      'رقم الهاتف' => $adminUser->phone,
      'آخر تسجيل دخول' => $adminUser->last_login_at?->format('Y-m-d H:i'),
  ], fn ($val) => filled($val));
@endphp
<article class="ab-profile-card" aria-label="بيانات مدير النظام">
  <div class="ab-profile-header">
    <div class="ab-profile-identity">
      <div class="ab-profile-photo"><span aria-hidden="true">{{ $adminLetter }}</span></div>
      <div class="ab-profile-meta">
        <h2>{{ $adminUser->name }}</h2>
        <p>{{ $adminUser->job_title ?? 'مدير النظام العام' }}</p>
      </div>
    </div>
    <span class="ab-profile-badge">صلاحية إدارة كاملة</span>
  </div>
  <div class="ab-profile-grid">
    @foreach($adminFields as $label => $value)
      <div class="ab-profile-field"><span>{{ $label }}</span><strong>{{ $value }}</strong></div>
    @endforeach
  </div>
</article>
<div class="ops-grid">
<article class="card ops-card"><h2>الحسابات وفريق العمل</h2><p class="ops-help">تنظيم حسابات المستخدمين وتفويض الموظفين.</p><div class="ops-toolbar"><a class="btn btn-primary" href="{{ route('admin.users.index') }}">المستخدمون</a><a class="btn btn-outline" href="{{ route('admin.employees.index') }}">الموظفون</a><a href="{{ route('admin.roles.index') }}">الأدوار</a></div></article>
<article class="card ops-card"><h2>الخدمات والصلاحيات</h2><p class="ops-help">إعداد الخدمات وقواعدها وتحديد صلاحيات المراجعة والإصدار.</p><div class="ops-toolbar"><a class="btn btn-primary" href="{{ route('admin.services.index') }}">إدارة الخدمات</a><a class="btn btn-outline" href="{{ route('admin.review-permissions.index') }}">صلاحيات الخدمات</a></div></article>
<article class="card ops-card"><h2>التقارير والرقابة</h2><p class="ops-help">استعراض المؤشرات الفعلية ومراجعة أثر العمليات الإدارية.</p><div class="ops-toolbar"><a class="btn btn-primary" href="{{ route('admin.reports.index') }}">التقارير والإحصائيات</a><a class="btn btn-outline" href="{{ route('admin.audit-logs.index') }}">سجل التدقيق</a></div></article>
</div><form method="POST" action="{{ route('logout') }}" class="ops-toolbar">@csrf<button type="submit" class="btn btn-outline gov-logout-button">تسجيل الخروج</button></form>
</div></section>
@endsection
