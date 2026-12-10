@extends('layouts.public')
@section('title', 'إدارة الطلبات - لوحة الإدارة')
@section('content')
<section class="ops-section">
  <div class="container">
    <div class="ops-page-head">
      <h1>إدارة الطلبات والمعاملات</h1>
      <p>مراجعة جميع الطلبات عبر القطاعات وتحديث حالاتها وإرسال الإشعارات الفورية للمستفيدين.</p>
    </div>

    <div class="ops-grid">
      @foreach($stats as $label => $value)
        <article class="ops-metric"><strong>{{ $value }}</strong><p>{{ $label }}</p></article>
      @endforeach
    </div>

    <article class="card ops-card">
      <h2>تصفية الطلبات</h2>
      <form method="GET" action="{{ route('admin.requests.index') }}" class="ops-form-grid">
        <div class="form-group">
          <label for="adm-ref">الرقم المرجعي</label>
          <input id="adm-ref" type="text" name="reference" class="form-control" value="{{ $filters['reference'] ?? '' }}">
        </div>
        <div class="form-group">
          <label for="adm-cit">اسم المواطن أو الرقم الوطني</label>
          <input id="adm-cit" type="text" name="citizen" class="form-control" value="{{ $filters['citizen'] ?? '' }}">
        </div>
        <div class="form-group">
          <label for="adm-sec">القطاع</label>
          <select id="adm-sec" name="sector" class="form-control">
            <option value="">كل القطاعات</option>
            <option value="identity" @selected(($filters['sector'] ?? '') === 'identity')>الأحوال المدنية</option>
            <option value="passports" @selected(($filters['sector'] ?? '') === 'passports')>الجوازات</option>
            <option value="residency" @selected(($filters['sector'] ?? '') === 'residency')>الإقامة</option>
            <option value="traffic" @selected(($filters['sector'] ?? '') === 'traffic')>المرور والمركبات</option>
            <option value="public_security" @selected(($filters['sector'] ?? '') === 'public_security')>الأمن العام</option>
          </select>
        </div>
        <div class="form-group">
          <label for="adm-st">الحالة</label>
          <select id="adm-st" name="status" class="form-control">
            <option value="">كل الحالات</option>
            @foreach(['submitted' => 'تم الإرسال', 'under_review' => 'قيد المراجعة', 'accepted' => 'مقبول', 'requires_correction' => 'بانتظار الاستكمال', 'approved' => 'تمت الموافقة', 'processing' => 'قيد التنفيذ', 'completed' => 'مكتمل', 'rejected' => 'مرفوض'] as $k => $v)
              <option value="{{ $k }}" @selected(($filters['status'] ?? '') === $k)>{{ $v }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group" style="display:flex;align-items:flex-end;gap:.5rem;">
          <button type="submit" class="btn btn-primary">تصفية</button>
          <a href="{{ route('admin.requests.index') }}" class="btn btn-outline">إعادة تعيين</a>
        </div>
      </form>
    </article>

    <article class="card ops-card">
      <h2>سجل الطلبات</h2>
      <div class="ops-table-wrap">
        <table>
          <thead><tr><th>المرجع</th><th>مقدم الطلب</th><th>الخدمة</th><th>تاريخ التقديم</th><th>الحالة</th><th>إجراء</th></tr></thead>
          <tbody>
            @forelse($requests as $req)
              @php($detail = $req->detailedStatus())
              <tr>
                <td dir="ltr">{{ $req->reference }}</td>
                <td>{{ $req->citizen?->name ?? '-' }}</td>
                <td>{{ $req->service_name }}</td>
                <td>{{ $req->submitted_at?->format('Y-m-d') ?? $req->created_at?->format('Y-m-d') }}</td>
                <td><span class="req-badge req-badge--{{ $detail['tone'] }}">{{ $detail['label'] }}</span></td>
                <td><a class="btn btn-outline" href="{{ route('admin.requests.show', $req->id) }}">مراجعة التفاصيل</a></td>
              </tr>
            @empty
              <tr><td colspan="6" class="ops-empty">لا توجد طلبات مطابقة.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div style="margin-top:1rem;">{{ $requests->links() }}</div>
    </article>
  </div>
</section>
@endsection
