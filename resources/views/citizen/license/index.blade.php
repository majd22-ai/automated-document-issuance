@extends('layouts.public')
@section('title', 'إصدار رخصة قيادة جديدة - بوابة المواطن')
@section('content')
@include('licensing._head')
<section class="section"><div class="gov-container lic-wrap">
  <h1>خدمة إصدار رخصة قيادة جديدة</h1>
  <p>الإدارة العامة للمرور — استرجاع تلقائي لبياناتك من السجل المدني ونتائج اختباراتك عبر أكواد الاجتياز الإلكترونية.</p>
  <p><a href="{{ route('citizen.dashboard') }}">العودة إلى لوحة المواطن</a> / <a href="{{ route('citizen.notifications.index') }}">إشعاراتي</a></p>

  <div class="lic-card" style="margin-bottom:18px">
    <h2>المرحلة الأولى: استرجاع البيانات الشخصية</h2>
    <p class="muted">أدخل رقمك الوطني للتحقق من الهوية واسترجاع بياناتك مباشرة من السجل المدني.</p>
    <form method="POST" action="{{ route('citizen.license.start') }}" class="lic-actions" style="align-items:flex-end">
      @csrf
      <div class="form-group" style="flex:1;min-width:240px;margin:0">
        <label class="form-label" for="national_id">الرقم الوطني</label>
        <input id="national_id" name="national_id" class="form-control" value="{{ old('national_id', $nationalId) }}" required placeholder="أدخل الرقم الوطني المرتبط بحسابك">
      </div>
      <button type="submit" class="btn btn-primary">استرجاع البيانات وبدء / استئناف الطلب</button>
    </form>
  </div>

  <div class="lic-card">
    <h2>طلباتي لإصدار رخصة القيادة</h2>
    <div class="table-wrapper"><table class="table">
      <thead><tr><th>رقم المعاملة</th><th>الفئة</th><th>الحالة</th><th>تاريخ التحديث</th><th></th></tr></thead>
      <tbody>
      @forelse($apps as $a)
        <tr>
          <td><strong>{{ $a->reference }}</strong></td>
          <td>{{ $a->license_class ?? 'لم تُحدد بعد' }}</td>
          <td><span class="badge {{ $a->status === 'issued' ? 'badge-success' : ($a->status === 'rejected' ? 'badge-danger' : 'badge-info') }}">{{ $a->statusLabel() }}</span></td>
          <td>{{ $a->updated_at->format('Y-m-d H:i') }}</td>
          <td><a class="btn btn-sm btn-primary" href="{{ route('citizen.license.show', $a) }}">{{ $a->isEditableByCitizen() ? 'استكمال الطلب' : 'متابعة الطلب' }}</a></td>
        </tr>
      @empty
        <tr><td colspan="5">لا توجد طلبات رخصة قيادة بعد. ابدأ بإدخال رقمك الوطني أعلاه.</td></tr>
      @endforelse
      </tbody></table></div>
  </div>
</div></section>
@endsection
