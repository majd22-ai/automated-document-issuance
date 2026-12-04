@extends('layouts.public')
@section('title', 'المركبات والمخالفات المرورية - حسابي')
@section('content')
<x-workspace-dashboard dashboard-role="citizen">
  <x-workspace-heading title="المركبات والمخالفات والقيود" role-label="مساحة المواطن" description="إدارة المركبات المسجلة، عرض المخالفات المرورية وسدادها تجريبيًا، ومتابعة رخص القيادة والسير." />
  @include('operations.messages')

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
    <h2>تسجيل مركبة جديدة (تجريبية)</h2>
    <form method="POST" action="{{ route('citizen.vehicles.store') }}" class="ops-form-grid">
      @csrf
      <div class="form-group">
        <label for="veh-plate">رقم اللوحة</label>
        <input id="veh-plate" type="text" name="plate_number" class="form-control" value="{{ old('plate_number') }}" required>
      </div>
      <div class="form-group">
        <label for="veh-type">نوع المركبة</label>
        <input id="veh-type" type="text" name="vehicle_type" class="form-control" value="{{ old('vehicle_type', 'خصوصي') }}" required>
      </div>
      <div class="form-group">
        <label for="veh-make">الطراز والموديل</label>
        <input id="veh-make" type="text" name="make_model" class="form-control" value="{{ old('make_model') }}" required>
      </div>
      <div class="form-group">
        <label for="veh-year">سنة الصنع</label>
        <input id="veh-year" type="number" name="year" class="form-control" value="{{ old('year', 2022) }}">
      </div>
      <div class="form-group">
        <label for="veh-exp">انتهاء رخصة السير</label>
        <input id="veh-exp" type="date" name="registration_expiry" class="form-control" value="{{ old('registration_expiry') }}">
      </div>
      <div class="form-group" style="display:flex;align-items:flex-end;">
        <button type="submit" class="btn btn-primary">تسجيل المركبة</button>
      </div>
    </form>
  </article>

  <article class="card ops-card">
    <h2>المركبات المسجلة</h2>
    <div class="ops-table-wrap">
      <table>
        <thead><tr><th>رقم اللوحة</th><th>النوع</th><th>الطراز</th><th>سنة الصنع</th><th>انتهاء رخصة السير</th><th>إجراء</th></tr></thead>
        <tbody>
          @forelse($vehicles as $veh)
            <tr>
              <td dir="ltr">{{ $veh->plate_number }}</td>
              <td>{{ $veh->vehicle_type }}</td>
              <td>{{ $veh->make_model }}</td>
              <td>{{ $veh->year ?? '-' }}</td>
              <td>{{ $veh->registration_expiry?->format('Y-m-d') ?? '-' }}</td>
              <td><a class="btn btn-outline" href="{{ route('services.catalog.show', 'vehicle-registration-renewal') }}">تجديد رخصة السير</a></td>
            </tr>
          @empty
            <tr><td colspan="6" class="ops-empty">لا توجد مركبات مسجلة حاليًا.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </article>

  <article class="card ops-card">
    <h2>المخالفات المرورية وسجل السداد</h2>
    <div class="ops-table-wrap">
      <table>
        <thead><tr><th>رقم المخالفة</th><th>الوصف</th><th>التاريخ</th><th>القيمة</th><th>الحالة</th><th>الإجراء / الإيصال</th></tr></thead>
        <tbody>
          @forelse($violations as $v)
            <tr>
              <td dir="ltr">{{ $v->violation_number }}</td>
              <td>{{ $v->description }} @if($v->location)<small>({{ $v->location }})</small>@endif</td>
              <td>{{ $v->violation_date?->format('Y-m-d') }}</td>
              <td>{{ $v->amount }} {{ $v->currency }}</td>
              <td><span class="ops-status">{{ $v->status === 'paid' ? 'مسددة' : 'غير مسددة' }}</span></td>
              <td>
                @if($v->status !== 'paid')
                  <form method="POST" action="{{ route('citizen.vehicles.violations.pay', $v->id) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">سداد تجريبي</button>
                  </form>
                @else
                  <span dir="ltr">{{ $v->receipt_reference }}</span>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="ops-empty">لا توجد مخالفات مرورية مسجلة على حسابك.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </article>

  <article class="card ops-card">
    <h2>وثائق القيادة والمركبات الصادرة</h2>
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
            <tr><td colspan="5" class="ops-empty">لا توجد وثائق قيادة أو مركبات صادرة بعد.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <p class="ops-toolbar" style="margin-top:1rem;">
      <a class="btn btn-primary" href="{{ route('services.catalog.show', 'vehicle-registration-renewal') }}">إصدار/تجديد استمارة مركبة</a>
      <a class="btn btn-outline" href="{{ route('services.catalog.show', 'vehicle-ownership-transfer') }}">نقل ملكية مركبة</a>
      <a class="btn btn-outline" href="{{ route('services.catalog.show', 'traffic-violations-inquiry') }}">طلب براءة ذمة مرورية</a>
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
