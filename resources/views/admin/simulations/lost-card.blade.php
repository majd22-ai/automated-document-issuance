@extends('layouts.public')
@section('title', 'إدارة محاكاة بلاغات الفقدان وصحيفة الثورة')
@section('content')
<x-workspace-dashboard dashboard-role="admin">
  <x-workspace-heading
    title="إدارة نظام محاكاة إجراءات فقدان البطاقة الشخصية"
    role-label="مساحة الإدارة والرقابة"
    description="متابعة بلاغات الشرطة التجريبية، وطلبات محاكاة النشر في صحيفة الثورة، وحافظات المستندات PDF الموحدة مع تسجيل التدقيق."
  />

  @include('operations.messages')

  <div class="ops-grid" aria-label="إحصائيات نظام المحاكاة">
    <article class="ops-metric"><strong>{{ $stats['reports_total'] }}</strong><p>إجمالي بلاغات الشرطة ({{ $stats['reports_registered'] }} مسجلة)</p></article>
    <article class="ops-metric"><strong>{{ $stats['pubs_total'] }}</strong><p>إجمالي طلبات النشر ({{ $stats['pubs_new'] }} اليوم · {{ $stats['pubs_completed'] }} مكتملة)</p></article>
    <article class="ops-metric"><strong>{{ $stats['bundles_total'] }}</strong><p>حافظات المستندات PDF الصادرة</p></article>
  </div>

  {{-- 1. قسم بلاغات الشرطة --}}
  <section class="card ops-card" aria-labelledby="admin-sim-police-heading">
    <h2 id="admin-sim-police-heading">1. قسم بلاغات الشرطة التجريبية</h2>
    <form method="GET" action="{{ route('admin.simulations.lost-card.index') }}" class="ops-toolbar">
      <div class="form-group">
        <label for="report_q">بحث برقم البلاغ أو اسم المواطن</label>
        <input id="report_q" class="form-control" type="search" name="report_q" value="{{ $reportSearch }}" placeholder="SIM-POL-... أو اسم المواطن">
      </div>
      <input type="hidden" name="pub_q" value="{{ $pubSearch }}">
      <button type="submit" class="btn btn-primary">بحث</button>
    </form>

    <div class="ops-table-wrap" tabindex="0" role="region" aria-label="جدول بلاغات الشرطة">
      <table>
        <thead>
          <tr>
            <th scope="col">رقم البلاغ</th>
            <th scope="col">اسم المواطن</th>
            <th scope="col">تاريخ التقديم</th>
            <th scope="col">الحالة</th>
            <th scope="col">الإجراءات</th>
          </tr>
        </thead>
        <tbody>
          @forelse($reports as $r)
            <tr>
              <td dir="ltr"><strong>{{ $r->report_number }}</strong></td>
              <td>{{ $r->citizen_name }}</td>
              <td dir="ltr">{{ $r->report_date?->format('Y-m-d H:i') }}</td>
              <td><span class="ops-status">{{ $r->statusLabel() }}</span></td>
              <td>
                <a class="btn btn-outline" href="{{ route('simulation.lost-card.police.show', $r) }}">التفاصيل</a>
                <a class="btn btn-outline" href="{{ route('simulation.lost-card.police.pdf', ['report' => $r, 'preview' => 1]) }}" target="_blank" rel="noopener">معاينة السند PDF</a>
              </td>
            </tr>
          @empty
            <tr><td colspan="5" class="ops-empty">لا توجد بلاغات شرطة تجريبية مطابقة.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    {{ $reports->links() }}
  </section>

  {{-- 2. قسم محاكاة صحيفة الثورة --}}
  <section class="card ops-card" aria-labelledby="admin-sim-pub-heading">
    <h2 id="admin-sim-pub-heading">2. قسم محاكاة صحيفة الثورة</h2>
    <form method="GET" action="{{ route('admin.simulations.lost-card.index') }}" class="ops-toolbar">
      <div class="form-group">
        <label for="pub_q">بحث برقم القيد أو رقم الطلب أو رقم البلاغ أو اسم المواطن</label>
        <input id="pub_q" class="form-control" type="search" name="pub_q" value="{{ $pubSearch }}" placeholder="SIM-TH-... أو SIM-PUB-... أو اسم المواطن">
      </div>
      <input type="hidden" name="report_q" value="{{ $reportSearch }}">
      <button type="submit" class="btn btn-primary">بحث</button>
    </form>

    <div class="ops-table-wrap" tabindex="0" role="region" aria-label="جدول محاكاة صحيفة الثورة">
      <table>
        <thead>
          <tr>
            <th scope="col">رقم القيد</th>
            <th scope="col">رقم الطلب</th>
            <th scope="col">اسم المواطن</th>
            <th scope="col">رقم البلاغ</th>
            <th scope="col">الحالة</th>
            <th scope="col">الإجراءات</th>
          </tr>
        </thead>
        <tbody>
          @forelse($publications as $p)
            <tr>
              <td dir="ltr"><strong>{{ $p->publication_register_number }}</strong></td>
              <td dir="ltr">{{ $p->request_number }}</td>
              <td>{{ $p->citizen_name }}</td>
              <td dir="ltr">{{ $p->police_report_number }}</td>
              <td><span class="ops-status">{{ $p->statusLabel() }}</span></td>
              <td style="display:flex;flex-wrap:wrap;gap:6px;">
                <a class="btn btn-outline" href="{{ route('simulation.lost-card.publication.show', $p) }}">معاينة</a>
                <a class="btn btn-outline" href="{{ route('simulation.lost-card.publication.certificate', ['publication' => $p, 'preview' => 1]) }}" target="_blank" rel="noopener">الإفادة PDF</a>
                <form method="POST" action="{{ route('admin.simulations.lost-card.publications.regenerate', $p) }}">
                  @csrf
                  <button type="submit" class="btn btn-outline">إعادة إنشاء المستندات</button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="ops-empty">لا توجد طلبات نشر تجريبية مطابقة.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    {{ $publications->links() }}
  </section>

  {{-- 3. قسم حافظة المستندات --}}
  <section class="card ops-card" aria-labelledby="admin-sim-bundle-heading">
    <h2 id="admin-sim-bundle-heading">3. قسم حافظة المستندات PDF</h2>
    <div class="ops-table-wrap" tabindex="0" role="region" aria-label="جدول حافظات المستندات">
      <table>
        <thead>
          <tr>
            <th scope="col">رقم الحافظة</th>
            <th scope="col">اسم المواطن</th>
            <th scope="col">رقم البلاغ</th>
            <th scope="col">رقم قيد النشر</th>
            <th scope="col">تاريخ الإنشاء</th>
            <th scope="col">الإجراءات</th>
          </tr>
        </thead>
        <tbody>
          @forelse($bundles as $b)
            <tr>
              <td dir="ltr"><strong>{{ $b->bundle_number }}</strong></td>
              <td>{{ $b->citizen?->name }}</td>
              <td dir="ltr">{{ $b->policeReport?->report_number }}</td>
              <td dir="ltr">{{ $b->publicationRequest?->publication_register_number }}</td>
              <td dir="ltr">{{ $b->created_at?->format('Y-m-d H:i') }}</td>
              <td style="display:flex;flex-wrap:wrap;gap:6px;">
                <a class="btn btn-outline" href="{{ route('simulation.lost-card.bundle.pdf', $b) }}">تحميل PDF</a>
                <form method="POST" action="{{ route('admin.simulations.lost-card.bundles.regenerate', $b) }}">
                  @csrf
                  <button type="submit" class="btn btn-outline">إعادة إصدار الملف</button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="ops-empty">لم تُصدر حافظات مستندات بعد.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    {{ $bundles->links() }}
  </section>
</x-workspace-dashboard>
@endsection
