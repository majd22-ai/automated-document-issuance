@extends('layouts.public')
@section('title', 'تقارير المواطن الرسمية - حسابي')
@section('content')
<x-workspace-dashboard dashboard-role="citizen">
  <x-workspace-heading title="تقارير المواطن الرسمية" role-label="مساحة المواطن" description="ملخص موثق لحسابك ووثائقك وطلباتك ومواعيدك في البوابة الوطنية." />

  <article class="card ops-card">
    <h2>ملخص الهوية والحساب</h2>
    <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:.75rem;">
      <div><dt>الاسم الكامل</dt><dd>{{ $citizen->name }}</dd></div>
      <div><dt>الرقم الوطني</dt><dd>{{ $citizen->nationalIdentity() ?? 'غير مسجل' }}</dd></div>
      <div><dt>حالة الحساب</dt><dd>{{ $citizen->accountStatusLabel() }}</dd></div>
      <div><dt>إجمالي الوثائق</dt><dd>{{ $documents->count() }}</dd></div>
      <div><dt>إجمالي الطلبات</dt><dd>{{ $applications->count() }}</dd></div>
      <div><dt>تاريخ التقرير</dt><dd>{{ now()->format('Y-m-d H:i') }}</dd></div>
    </dl>
  </article>

  <article class="card ops-card">
    <h2>سجل الوثائق الصادرة</h2>
    <div class="ops-table-wrap">
      <table>
        <thead><tr><th>نوع الوثيقة</th><th>الرقم</th><th>الحالة</th><th>تاريخ الإصدار</th><th>تاريخ الانتهاء</th></tr></thead>
        <tbody>
          @forelse($documents as $doc)
            <tr>
              <td>{{ $doc->document_type }}</td>
              <td dir="ltr">{{ $doc->document_number }}</td>
              <td><span class="ops-status">{{ $doc->validityLabel() }}</span></td>
              <td>{{ $doc->issued_at?->format('Y-m-d') ?? '-' }}</td>
              <td>{{ $doc->expires_at?->format('Y-m-d') ?? 'غير محدد' }}</td>
            </tr>
          @empty
            <tr><td colspan="5" class="ops-empty">لا توجد وثائق صادرة مسجلة حتى الآن.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </article>

  <article class="card ops-card">
    <h2>سجل الطلبات والمعاملات</h2>
    <div class="ops-table-wrap">
      <table>
        <thead><tr><th>المرجع</th><th>الخدمة</th><th>الحالة</th><th>تاريخ التقديم</th></tr></thead>
        <tbody>
          @forelse($applications as $app)
            <tr>
              <td dir="ltr">{{ $app->reference }}</td>
              <td>{{ $app->service_name }}</td>
              <td><span class="ops-status">{{ $app->statusLabel() }}</span></td>
              <td>{{ $app->submitted_at?->format('Y-m-d') ?? $app->created_at?->format('Y-m-d') }}</td>
            </tr>
          @empty
            <tr><td colspan="4" class="ops-empty">لا توجد طلبات مسجلة حتى الآن.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </article>
</x-workspace-dashboard>
@endsection
