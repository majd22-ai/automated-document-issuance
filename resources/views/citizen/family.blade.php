@extends('layouts.public')
@section('title', 'أفراد الأسرة والسجل العائلي - حسابي')
@section('content')
<x-workspace-dashboard dashboard-role="citizen">
  <x-workspace-heading title="أفراد الأسرة والسجل العائلي" role-label="مساحة المواطن" description="استعراض أفراد الأسرة المرتبطين بسجلك والوصول السريع لخدمات الأسرة والأحوال المدنية." />

  <article class="card ops-card">
    <h2>أفراد الأسرة المسجلون</h2>
    <div class="ops-table-wrap">
      <table>
        <thead><tr><th>الاسم</th><th>الرقم الوطني</th><th>صلة القرابة</th><th>تاريخ الميلاد</th><th>مكان الميلاد</th></tr></thead>
        <tbody>
          @forelse($members as $member)
            <tr>
              <td>{{ $member->name }}</td>
              <td dir="ltr">{{ $member->national_id }}</td>
              <td>{{ $member->family_role }}</td>
              <td>{{ $member->birth_date }}</td>
              <td>{{ $member->birth_place }}</td>
            </tr>
          @empty
            <tr><td colspan="5" class="ops-empty">لا توجد بيانات أفراد أسرة مرتبطة بسجلك التجريبي حاليًا.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <p class="ops-toolbar" style="margin-top:1rem;">
      <a class="btn btn-primary" href="{{ route('services.catalog.show', 'family-record-issuance') }}">طلب قيد عائلي</a>
      <a class="btn btn-outline" href="{{ route('services.catalog.show', 'birth-certificate-first-issue') }}">إصدار شهادة ميلاد</a>
      <a class="btn btn-outline" href="{{ route('services.catalog.show', 'death-certificate-first-issue') }}">إصدار شهادة وفاة</a>
    </p>
  </article>

  <article class="card ops-card">
    <h2>طلبات الأسرة السابقة</h2>
    <div class="ops-table-wrap">
      <table>
        <thead><tr><th>المرجع</th><th>الخدمة</th><th>الحالة</th></tr></thead>
        <tbody>
          @forelse($familyRequests as $req)
            <tr>
              <td dir="ltr">{{ $req->reference }}</td>
              <td>{{ $req->service_name }}</td>
              <td><span class="ops-status">{{ $req->statusLabel() }}</span></td>
            </tr>
          @empty
            <tr><td colspan="3" class="ops-empty">لم تقدم طلبات تخص أفراد الأسرة بعد.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </article>
</x-workspace-dashboard>
@endsection
