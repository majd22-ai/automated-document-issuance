@extends('layouts.public')
@section('title', 'الاستعلامات - منصة الإصدار الآلي للوثائق')
@section('content')
<section class="section">
  <div class="gov-container">
    <div class="section-header">
      <h1>قسم الاستعلامات الموحد</h1>
      <p>ابحث واستعلم عن الطلبات والمعاملات والوثائق والمواعيد والمركبات والمخالفات والتابعين والمدفوعات حسب القطاع.</p>
    </div>

    <div class="inquiries-sector-tabs" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:.6rem;margin-bottom:1.25rem;">
      @foreach($sectors as $key => $label)
        <a
          href="{{ $key === 'all' ? route('inquiries.index') : route('inquiries.sector', $key) }}"
          class="btn {{ $activeSector === $key ? 'btn-primary' : 'btn-outline' }}"
          style="width:100%;justify-content:center;white-space:normal;text-align:center;line-height:1.45;min-height:46px;"
        >{{ $label }}</a>
      @endforeach
    </div>

    @guest
      <article class="card ops-card" style="padding:1.5rem;margin-bottom:1.5rem;">
        <h2>تسجيل الدخول مطلوب لعرض سجلاتك الخاصة</h2>
        <p class="ops-help">لحماية خصوصية البيانات، يرجى تسجيل الدخول للبحث في طلباتك ووثائقك ومواعيدك ومدفوعاتك، أو استخدام <a href="{{ route('public.verify') }}">بوابة التحقق الإلكتروني من الوثائق</a>.</p>
        <div class="ops-toolbar" style="margin-top:1rem;">
          <a href="{{ route('login') }}" class="btn btn-primary">تسجيل الدخول</a>
          <a href="{{ route('public.verify') }}" class="btn btn-outline">التحقق الإلكتروني من الوثائق</a>
        </div>
      </article>
    @else
    <article class="card ops-card" style="padding:1.5rem;margin-bottom:1.5rem;">
      <h2>البحث وتصفية الاستعلام</h2>
      <form method="GET" action="{{ $activeSector === 'all' ? route('inquiries.index') : route('inquiries.sector', $activeSector) }}" class="ops-form-grid">
        <div class="form-group">
          <label for="inq-ref">الرقم المرجعي</label>
          <input id="inq-ref" type="text" name="reference" class="form-control" value="{{ $filters['reference'] ?? '' }}" placeholder="مثال: REQ-...">
        </div>
        <div class="form-group">
          <label for="inq-id">رقم الطلب</label>
          <input id="inq-id" type="number" name="request_id" class="form-control" value="{{ $filters['request_id'] ?? '' }}">
        </div>
        @if($isStaff)
          <div class="form-group">
            <label for="inq-nid">الرقم الوطني للمستفيد</label>
            <input id="inq-nid" type="text" name="national_id" class="form-control" value="{{ $filters['national_id'] ?? '' }}">
          </div>
        @endif
        <div class="form-group">
          <label for="inq-svc">الخدمة</label>
          <select id="inq-svc" name="service_code" class="form-control">
            <option value="">جميع الخدمات</option>
            @foreach($servicesList as $svc)
              <option value="{{ $svc->code }}" @selected(($filters['service_code'] ?? '') === $svc->code)>{{ $svc->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group">
          <label for="inq-status">الحالة</label>
          <select id="inq-status" name="status" class="form-control">
            <option value="">جميع الحالات</option>
            @foreach(['submitted' => 'تم الإرسال', 'under_review' => 'قيد المراجعة', 'accepted' => 'مقبول', 'requires_correction' => 'بانتظار استكمال المستندات', 'approved' => 'تمت الموافقة', 'processing' => 'قيد التنفيذ', 'completed' => 'مكتمل', 'rejected' => 'مرفوض'] as $st => $stLabel)
              <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ $stLabel }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group">
          <label for="inq-from">من تاريخ</label>
          <input id="inq-from" type="date" name="from_date" class="form-control" value="{{ $filters['from_date'] ?? '' }}">
        </div>
        <div class="form-group">
          <label for="inq-to">إلى تاريخ</label>
          <input id="inq-to" type="date" name="to_date" class="form-control" value="{{ $filters['to_date'] ?? '' }}">
        </div>
        <div class="form-group" style="display:flex;align-items:flex-end;gap:.5rem;">
          <button type="submit" class="btn btn-primary">تنفيذ الاستعلام</button>
          <a href="{{ route('inquiries.index') }}" class="btn btn-outline">إعادة تعيين</a>
        </div>
      </form>
    </article>

      <article class="card ops-card" style="padding:1.5rem;margin-bottom:1.5rem;">
        <h2>نتائج استعلام الطلبات والمعاملات</h2>
        <div class="ops-table-wrap">
          <table>
            <thead>
              <tr><th>الرقم المرجعي</th><th>الخدمة</th><th>تاريخ التقديم</th><th>الحالة</th><th>آخر تحديث</th><th>الإجراء</th></tr>
            </thead>
            <tbody>
              @forelse($requests as $req)
                @php($detail = $req->detailedStatus())
                <tr>
                  <td dir="ltr">{{ $req->reference }}</td>
                  <td>{{ $req->service_name }}</td>
                  <td>{{ $req->submitted_at?->format('Y-m-d') ?? $req->created_at?->format('Y-m-d') }}</td>
                  <td><span class="req-badge req-badge--{{ $detail['tone'] }}">{{ $detail['label'] }}</span></td>
                  <td>{{ $req->updated_at?->format('Y-m-d H:i') }}</td>
                  <td>
                    @if(auth()->user()->role === 'admin')
                      <a class="btn btn-outline" href="{{ route('admin.requests.show', $req->id) }}">عرض التفاصيل</a>
                    @elseif(auth()->user()->role === 'employee')
                      <a class="btn btn-outline" href="{{ route('employee.tracking.show', $req->id) }}">عرض التفاصيل</a>
                    @else
                      <a class="btn btn-outline" href="{{ route('citizen.applications.show', $req->id) }}">عرض التفاصيل</a>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="6" class="ops-empty">لا توجد طلبات مطابقة لمعايير الاستعلام الحالية.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div style="margin-top:1rem;">{{ $requests->links() }}</div>
      </article>

      @if($activeSector === 'appointments')
        <article class="card ops-card" style="padding:1.5rem;">
          <h2>استعلامات المواعيد</h2>
          <div class="ops-table-wrap">
            <table>
              <thead><tr><th>رقم الموعد</th><th>الطلب</th><th>التاريخ والوقت</th><th>الحالة</th></tr></thead>
              <tbody>
                @forelse($extra['appointments'] as $apt)
                  <tr>
                    <td>#{{ $apt->id }}</td>
                    <td dir="ltr">{{ $apt->application?->reference ?? '-' }}</td>
                    <td>{{ $apt->slot?->starts_at?->format('Y-m-d H:i') ?? '-' }}</td>
                    <td><span class="ops-status">{{ $apt->status }}</span></td>
                  </tr>
                @empty
                  <tr><td colspan="4" class="ops-empty">لا توجد مواعيد مسجلة.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </article>
      @elseif($activeSector === 'documents')
        <article class="card ops-card" style="padding:1.5rem;">
          <h2>استعلامات الوثائق الرقمية</h2>
          <div class="ops-table-wrap">
            <table>
              <thead><tr><th>نوع الوثيقة</th><th>الرقم</th><th>الإصدار</th><th>الانتهاء</th><th>الحالة</th></tr></thead>
              <tbody>
                @forelse($extra['documents'] as $doc)
                  <tr>
                    <td>{{ $doc->document_type }}</td>
                    <td dir="ltr">{{ $doc->document_number }}</td>
                    <td>{{ $doc->issued_at?->format('Y-m-d') ?? '-' }}</td>
                    <td>{{ $doc->expires_at?->format('Y-m-d') ?? 'غير محدد' }}</td>
                    <td><span class="ops-status">{{ $doc->validityLabel() }}</span></td>
                  </tr>
                @empty
                  <tr><td colspan="5" class="ops-empty">لا توجد وثائق مسجلة.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </article>
      @elseif($activeSector === 'dependents')
        <article class="card ops-card" style="padding:1.5rem;">
          <h2>استعلامات التابعين وأفراد الأسرة</h2>
          <div class="ops-table-wrap">
            <table>
              <thead><tr><th>الاسم</th><th>صلة القرابة</th><th>رقم الهوية</th><th>الوثيقة</th><th>انتهاء الوثيقة</th></tr></thead>
              <tbody>
                @forelse($extra['dependents'] as $dep)
                  <tr>
                    <td>{{ $dep->full_name }}</td>
                    <td>{{ $dep->relation }}</td>
                    <td dir="ltr">{{ $dep->identity_number }}</td>
                    <td>{{ $dep->document_type }}</td>
                    <td>{{ $dep->document_expiry?->format('Y-m-d') ?? '-' }}</td>
                  </tr>
                @empty
                  <tr><td colspan="5" class="ops-empty">لا يوجد تابعون مسجلون.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </article>
      @elseif($activeSector === 'traffic')
        <article class="card ops-card" style="padding:1.5rem;">
          <h2>استعلامات المركبات والمخالفات المرورية</h2>
          <div class="ops-table-wrap">
            <table>
              <thead><tr><th>رقم اللوحة</th><th>النوع</th><th>الطراز</th><th>انتهاء السير</th></tr></thead>
              <tbody>
                @forelse($extra['vehicles'] as $veh)
                  <tr>
                    <td dir="ltr">{{ $veh->plate_number }}</td>
                    <td>{{ $veh->vehicle_type }}</td>
                    <td>{{ $veh->make_model }}</td>
                    <td>{{ $veh->registration_expiry?->format('Y-m-d') ?? '-' }}</td>
                  </tr>
                @empty
                  <tr><td colspan="4" class="ops-empty">لا توجد مركبات مسجلة.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
          <div class="ops-table-wrap" style="margin-top:1rem;">
            <table>
              <thead><tr><th>رقم المخالفة</th><th>الوصف</th><th>القيمة</th><th>الحالة</th><th>الإيصال</th></tr></thead>
              <tbody>
                @forelse($extra['violations'] as $v)
                  <tr>
                    <td dir="ltr">{{ $v->violation_number }}</td>
                    <td>{{ $v->description }}</td>
                    <td>{{ $v->amount }} {{ $v->currency }}</td>
                    <td><span class="ops-status">{{ $v->status === 'paid' ? 'مسددة' : 'غير مسددة' }}</span></td>
                    <td dir="ltr">{{ $v->receipt_reference ?? '-' }}</td>
                  </tr>
                @empty
                  <tr><td colspan="5" class="ops-empty">لا توجد مخالفات مرورية.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </article>
      @elseif($activeSector === 'payments')
        <article class="card ops-card" style="padding:1.5rem;">
          <h2>استعلامات الفواتير والمدفوعات</h2>
          <div class="ops-table-wrap">
            <table>
              <thead><tr><th>رقم الفاتورة</th><th>الطلب</th><th>المبلغ</th><th>الحالة</th></tr></thead>
              <tbody>
                @forelse($extra['charges'] as $chg)
                  <tr>
                    <td dir="ltr">{{ $chg->invoice_number }}</td>
                    <td dir="ltr">{{ $chg->application?->reference ?? '-' }}</td>
                    <td>{{ $chg->amount }} {{ $chg->currency }}</td>
                    <td><span class="ops-status">{{ $chg->status === 'paid' ? 'مدفوعة' : 'مستحقة' }}</span></td>
                  </tr>
                @empty
                  <tr><td colspan="4" class="ops-empty">لا توجد فواتير مسجلة.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </article>
      @endif
    @endguest
  </div>
</section>
@endsection
