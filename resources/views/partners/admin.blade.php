@extends('layouts.public')
@section('title', 'إدارة الأنظمة والجهات المرتبطة - مدير النظام')
@section('content')
@include('licensing._head')
<section class="section"><div class="gov-container lic-wrap">
  <h1>الأنظمة والجهات المرتبطة (نظرة الإدارة)</h1>
  <p><a href="{{ route('admin.dashboard') }}">العودة إلى لوحة الإدارة</a></p>

  <div class="lic-card" style="margin-bottom:16px">
    <h2>الجهات المرتبطة</h2>
    <div class="table-wrapper"><table class="table">
      <thead><tr><th>الرمز</th><th>الاسم</th><th>النوع</th><th>المدينة</th><th>الموظفون</th><th>الحالة</th></tr></thead>
      <tbody>
      @foreach($institutions as $i)
        <tr>
          <td>{{ $i->code }}</td><td>{{ $i->name }}</td><td>{{ \App\Models\Institution::TYPES[$i->type] ?? $i->type }}</td>
          <td>{{ $i->city ?? '—' }}</td><td>{{ $i->staff_count }}</td>
          <td><span class="badge {{ $i->is_active ? 'badge-success' : 'badge-danger' }}">{{ $i->is_active ? 'نشط' : 'موقوف' }}</span></td>
        </tr>
      @endforeach
      </tbody></table></div>
  </div>

  <div class="lic-card" style="margin-bottom:16px">
    <h2>حسابات الجهات المرتبطة والمرور</h2>
    <div class="table-wrapper"><table class="table">
      <thead><tr><th>الاسم</th><th>الدور</th><th>البريد الإلكتروني</th><th>الحالة</th></tr></thead>
      <tbody>
      @foreach($staff as $u)
        <tr>
          <td>{{ $u->name }}</td><td>{{ \App\Services\Licensing\Partners::ROLE_LABELS[$u->role] ?? $u->role }}</td>
          <td>{{ $u->email }}</td><td>{{ $u->is_active ? 'نشط' : 'موقوف' }}</td>
        </tr>
      @endforeach
      </tbody></table></div>
  </div>

  <div class="lic-grid">
    <div class="lic-card">
      <h2>إحصائيات الأكواد</h2>
      <ul>
        @forelse($codeStats as $row)
          <li>{{ config("licensing.types.{$row->exam_type}.label", $row->exam_type) }} — {{ $row->status }}: <strong>{{ $row->total }}</strong></li>
        @empty
          <li>لا توجد أكواد صادرة بعد.</li>
        @endforelse
      </ul>
    </div>
    <div class="lic-card">
      <h2>سجل رسائل SMS المحاكاة (آخر 10)</h2>
      <div class="lic-sim">{{ config('licensing.sms_simulation_notice') }}</div>
      @forelse($sms as $m)
        <p style="border-bottom:1px solid var(--border-light);padding-bottom:6px">
          <small class="muted">{{ $m->national_id }} — {{ $m->phone ?? 'بدون رقم' }} — {{ $m->created_at }}</small><br>
          {{ $m->body }}
        </p>
      @empty
        <p class="muted">لا توجد رسائل بعد.</p>
      @endforelse
    </div>
  </div>
</div></section>
@endsection
