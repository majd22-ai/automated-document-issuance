@extends('layouts.public')
@section('title', 'المركبات والقيود المرورية والسفر - حسابي')
@section('content')
<x-workspace-dashboard dashboard-role="citizen">
  <x-workspace-heading title="المركبات والمرور وحالة القيود" role-label="مساحة المواطن" description="متابعة رخص القيادة واستمارات المركبات والمخالفات وحالة إيقاف الخدمات وقيود السفر." />

  <article class="card ops-card">
    <h2>حالة القيود وإيقاف الخدمات والسفر</h2>
    @if($assessments->isEmpty())
      <div class="alert alert-success" role="status">لا توجد أي قيود سفر أو موانع أو إيقاف خدمات مسجلة على حسابك حاليًا.</div>
    @else
      <div class="alert alert-danger" role="alert">
        توجد ملاحظات أو قيود مسجلة في التقييم:
        <ul>
          @foreach($assessments as $a)
            <li>{{ $a->public_block_reason ?: 'راجع الجهة المختصة لمراجعة القيد المسجل.' }}</li>
          @endforeach
        </ul>
      </div>
    @endif
  </article>

  <article class="card ops-card">
    <h2>وثائق القيادة والمركبات المسجلة</h2>
    <div class="ops-table-wrap">
      <table>
        <thead><tr><th>النوع</th><th>الرقم</th><th>الحالة</th><th>الإصدار</th><th>الانتهاء</th></tr></thead>
        <tbody>
          @forelse($trafficDocuments as $doc)
            <tr>
              <td>{{ $doc->document_type }}</td>
              <td dir="ltr">{{ $doc->document_number }}</td>
              <td><span class="ops-status">{{ $doc->validityLabel() }}</span></td>
              <td>{{ $doc->issued_at?->format('Y-m-d') ?? '-' }}</td>
              <td>{{ $doc->expires_at?->format('Y-m-d') ?? 'غير محدد' }}</td>
            </tr>
          @empty
            <tr><td colspan="5" class="ops-empty">لا توجد رخص قيادة أو استمارات مركبات صادرة بعد.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <p class="ops-toolbar" style="margin-top:1rem;">
      <a class="btn btn-primary" href="{{ route('services.catalog.show', 'vehicle-registration-renewal') }}">إصدار/تجديد استمارة مركبة</a>
      <a class="btn btn-outline" href="{{ route('services.catalog.show', 'vehicle-ownership-transfer') }}">نقل ملكية مركبة</a>
      <a class="btn btn-outline" href="{{ route('services.catalog.show', 'traffic-violations-inquiry') }}">المخالفات وبراءة الذمة</a>
    </p>
  </article>

  <article class="card ops-card">
    <h2>طلبات المرور والمركبات</h2>
    <div class="ops-table-wrap">
      <table>
        <thead><tr><th>المرجع</th><th>الخدمة</th><th>الحالة</th></tr></thead>
        <tbody>
          @forelse($trafficRequests as $req)
            <tr>
              <td dir="ltr">{{ $req->reference }}</td>
              <td>{{ $req->service_name }}</td>
              <td><span class="ops-status">{{ $req->statusLabel() }}</span></td>
            </tr>
          @empty
            <tr><td colspan="3" class="ops-empty">لا توجد طلبات مرورية مقدمة حتى الآن.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </article>
</x-workspace-dashboard>
@endsection
