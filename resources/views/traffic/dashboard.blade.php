@extends('layouts.public')
@section('title', ($role === 'traffic_officer' ? 'لوحة موظف المرور' : 'لوحة رئيس قسم الرخص').' - الإدارة العامة للمرور')
@section('content')
@include('licensing._head')
<section class="section"><div class="gov-container lic-wrap">
  <h1>{{ $role === 'traffic_officer' ? 'لوحة موظف المرور — مراجعة طلبات الرخص' : 'لوحة رئيس قسم الرخص — الاعتماد النهائي وإصدار الرخص' }}</h1>
  <div class="lic-grid">
    <div class="lic-card"><h3>بانتظار مراجعة المرور</h3><div class="lic-stat">{{ $counts['submitted'] ?? 0 }}</div></div>
    <div class="lic-card"><h3>بانتظار الاعتماد النهائي</h3><div class="lic-stat">{{ $counts['referred'] ?? 0 }}</div></div>
    <div class="lic-card"><h3>رخص صادرة</h3><div class="lic-stat">{{ $counts['issued'] ?? 0 }}</div></div>
    <div class="lic-card"><h3>معادة / مرفوضة</h3><div class="lic-stat">{{ ($counts['returned'] ?? 0) + ($counts['rejected'] ?? 0) }}</div></div>
  </div>

  <form method="GET" class="lic-actions" style="margin-bottom:12px">
    <select name="status" class="form-control" style="max-width:240px">
      <option value="">قائمة عملي الافتراضية</option>
      @foreach(\App\Models\LicenseApplication::STATUS_LABELS as $k => $lbl)
        @if($k !== 'draft')<option value="{{ $k }}" @selected($filter === $k)>{{ $lbl }}</option>@endif
      @endforeach
    </select>
    <button class="btn btn-outline">تصفية</button>
  </form>

  <div class="table-wrapper"><table class="table">
    <thead><tr><th>رقم المعاملة</th><th>المواطن</th><th>الرقم الوطني</th><th>الفئة</th><th>الحالة</th><th>تاريخ التقديم</th><th></th></tr></thead>
    <tbody>
    @forelse($apps as $a)
      <tr>
        <td><strong>{{ $a->reference }}</strong></td>
        <td>{{ $a->personal_data['name_ar'] ?? $a->citizen->name ?? '—' }}</td>
        <td>{{ $a->national_id }}</td>
        <td>{{ $a->license_class ?? '—' }}</td>
        <td><span class="badge {{ $a->status === 'issued' ? 'badge-success' : ($a->status === 'rejected' ? 'badge-danger' : 'badge-info') }}">{{ $a->statusLabel() }}</span></td>
        <td>{{ $a->submitted_at?->format('Y-m-d H:i') ?? '—' }}</td>
        <td><a class="btn btn-sm btn-primary" href="{{ route('traffic.applications.show', $a) }}">مراجعة</a></td>
      </tr>
    @empty
      <tr><td colspan="7">لا توجد طلبات في هذه القائمة.</td></tr>
    @endforelse
    </tbody></table></div>
  {{ $apps->links() }}
</div></section>
@endsection
