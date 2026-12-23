@extends('layouts.public')
@section('title', 'مراجعة طلب رخصة '.$app->reference.' - الإدارة العامة للمرور')
@section('content')
@include('licensing._head')
@php $extra = $app->extra_data ?? []; @endphp
<section class="section"><div class="gov-container lic-wrap">
  <h1>مراجعة طلب رخصة قيادة — {{ $app->reference }}</h1>
  <p>
    الحالة: <span class="badge {{ $app->status === 'issued' ? 'badge-success' : ($app->status === 'rejected' ? 'badge-danger' : 'badge-info') }}">{{ $app->statusLabel() }}</span>
    — <a href="{{ route(auth()->user()->role.'.dashboard') }}">العودة إلى اللوحة</a>
  </p>

  <div class="lic-actions" style="margin-bottom:14px">
    <a class="btn btn-outline" target="_blank" href="{{ route('traffic.applications.form', $app) }}">طباعة الاستمارة (PDF)</a>
    @if($license)
      <a class="btn btn-primary" target="_blank" href="{{ route('traffic.licenses.card', $license) }}">طباعة رخصة القيادة (PDF)</a>
    @endif
  </div>

  <div class="lic-grid">
    <div class="lic-card">
      <h2>بيانات المواطن (من السجل المدني)</h2>
      <dl class="lic-kv">
        <dt>الاسم بالعربية</dt><dd>{{ $person['name_ar'] ?? '—' }}</dd>
        <dt>الاسم بالإنجليزية</dt><dd>{{ $extra['name_en'] ?? '—' }}</dd>
        <dt>الرقم الوطني</dt><dd>{{ $app->national_id }}</dd>
        <dt>تاريخ ومحل الميلاد</dt><dd>{{ $person['birth_date'] ?? '—' }} — {{ $person['birth_place'] ?? '—' }}</dd>
        <dt>الجنس / الجنسية</dt><dd>{{ $person['gender'] ?? '—' }} — {{ $person['nationality'] ?? '—' }}</dd>
        <dt>البطاقة الشخصية</dt><dd>{{ $person['id_card_number'] ?? '—' }} ({{ $person['id_card_status'] ?? '—' }})</dd>
        <dt>الهاتف</dt><dd>{{ $person['phone'] ?? '—' }} @if(!empty($extra['alternate_phone'])) / {{ $extra['alternate_phone'] }} @endif</dd>
      </dl>
    </div>
    <div class="lic-card">
      <h2>البيانات المستكملة وفئة الرخصة</h2>
      <dl class="lic-kv">
        <dt>فئة الرخصة</dt><dd><strong>{{ $app->license_class }}</strong></dd>
        <dt>الديانة</dt><dd>{{ $extra['religion'] ?? '—' }}</dd>
        <dt>الحالة الاجتماعية</dt><dd>{{ $extra['marital_status'] ?? '—' }}</dd>
        <dt>المهنة</dt><dd>{{ $extra['profession'] ?? '—' }}</dd>
        <dt>المستوى التعليمي</dt><dd>{{ $extra['education_level'] ?? '—' }}</dd>
        <dt>فصيلة الدم</dt><dd>{{ $extra['blood_type'] ?? '—' }}</dd>
        <dt>العنوان</dt><dd>{{ trim(($extra['city'] ?? '').' '.($extra['street'] ?? '')) ?: '—' }}</dd>
      </dl>
    </div>
  </div>

  <div class="lic-card" style="margin-bottom:16px">
    <h2>نتائج الفحوصات والاختبارات والجهات المصدرة للأكواد</h2>
    <div class="lic-grid">
      @foreach(['medical', 'theory', 'practical'] as $t)
        @php $cd = $states[$t]['code']; $ex = $states[$t]['exam']; @endphp
        <div class="lic-card" style="box-shadow:none">
          <h3>{{ $states[$t]['label'] }}</h3>
          @if($cd && $ex)
            <dl class="lic-kv" style="grid-template-columns:8rem 1fr">
              <dt>الجهة المصدرة</dt><dd>{{ $cd->institution->name ?? '—' }}</dd>
              <dt>الموظف المعتمد</dt><dd>{{ $cd->issuer->name ?? $ex->examiner_name }}</dd>
              <dt>تاريخ الاعتماد</dt><dd>{{ $ex->approved_at?->format('Y-m-d H:i') }}</dd>
              <dt>تاريخ الانتهاء</dt><dd>{{ $cd->expires_at->format('Y-m-d') }}</dd>
              @if($t === 'medical')
                <dt>النتيجة</dt><dd>لائق طبيًا — النظر: {{ $ex->vision }} {{ $ex->uses_glasses ? '(بنظارة)' : '' }} — السمع: {{ $ex->hearing }}</dd>
              @elseif($t === 'theory')
                <dt>الدرجة</dt><dd>{{ $ex->total_score }} / 100</dd>
              @elseif($t === 'practical')
                <dt>الفئة المختبرة</dt><dd><strong>{{ $ex->license_class }}</strong></dd>
                <dt>الدرجة</dt><dd>{{ $ex->total_score }}%</dd>
              @endif
            </dl>
          @else
            <p class="muted">لا يوجد كود مرتبط.</p>
          @endif
        </div>
      @endforeach
    </div>
  </div>

  @can('review', $app)
    <div class="lic-card">
      <h2>قرار موظف المرور</h2>
      <form method="POST" action="{{ route('traffic.applications.officer', $app) }}">
        @csrf
        <div class="form-group">
          <label class="form-label" for="officer_reason">ملاحظة / سبب الإعادة أو الرفض (مطلوب عند الإعادة أو الرفض)</label>
          <textarea id="officer_reason" name="reason" class="form-control" rows="3">{{ old('reason') }}</textarea>
        </div>
        <div class="lic-actions">
          <button type="submit" name="action" value="refer" class="btn btn-primary">قبول وإحالة للاعتماد النهائي</button>
          <button type="submit" name="action" value="return" class="btn btn-warning">إعادة للاستكمال</button>
          <button type="submit" name="action" value="reject" class="btn btn-danger">رفض الطلب</button>
        </div>
      </form>
    </div>
  @endcan

  @can('decide', $app)
    <div class="lic-card">
      <h2>قرار رئيس قسم الرخص (الاعتماد النهائي)</h2>
      @if($app->officer)<p class="muted">أحال الطلب: {{ $app->officer->name }} @if($app->officer_note) — «{{ $app->officer_note }}» @endif</p>@endif
      <form method="POST" action="{{ route('traffic.applications.head', $app) }}">
        @csrf
        <div class="form-group">
          <label class="form-label" for="head_reason">ملاحظة / سبب القرار</label>
          <textarea id="head_reason" name="reason" class="form-control" rows="3">{{ old('reason') }}</textarea>
        </div>
        <div class="lic-actions">
          <button type="submit" name="action" value="approve" class="btn btn-success">اعتماد نهائي وإصدار رخصة القيادة</button>
          <button type="submit" name="action" value="return" class="btn btn-warning">إعادة للمواطن للاستكمال</button>
          <button type="submit" name="action" value="reject" class="btn btn-danger">رفض الطلب</button>
        </div>
      </form>
    </div>
  @endcan

  @if($license)
    <div class="lic-card" style="margin-top:16px;border-color:#14692f">
      <h2>بيانات الرخصة الصادرة</h2>
      <dl class="lic-kv">
        <dt>رقم الرخصة</dt><dd><strong>{{ $license->license_number }}</strong></dd>
        <dt>الفئة</dt><dd>{{ $license->license_class }}</dd>
        <dt>تاريخ الإصدار</dt><dd>{{ $license->issued_at->format('Y-m-d') }}</dd>
        <dt>تاريخ الانتهاء</dt><dd>{{ $license->expires_at->format('Y-m-d') }}</dd>
      </dl>
    </div>
  @endif
</div></section>
@endsection
