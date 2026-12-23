@extends('layouts.public')
@section('title', 'طلب رخصة قيادة '.$app->reference.' - بوابة المواطن')
@section('content')
@include('licensing._head')
@php
  $p = $app->personal_data ?? [];
  $e = $app->extra_data ?? [];
  $editable = $app->isEditableByCitizen();
  $stateLabels = \App\Services\Licensing\LicenseApplicationService::STATE_LABELS;
@endphp
<section class="section"><div class="gov-container lic-wrap">
  <h1>طلب إصدار رخصة قيادة جديدة — {{ $app->reference }}</h1>
  <p>
    الحالة: <span class="badge {{ $app->status === 'issued' ? 'badge-success' : ($app->status === 'rejected' ? 'badge-danger' : 'badge-info') }}">{{ $app->statusLabel() }}</span>
    — <a href="{{ route('citizen.license.index') }}">طلباتي</a> / <a href="{{ route('citizen.notifications.index') }}">إشعاراتي</a>
  </p>

  @if($app->citizen_visible_reason)
    <div class="alert {{ $app->status === 'rejected' ? 'alert-danger' : 'alert-warning' }}" role="alert">
      <strong>ملاحظة الإدارة العامة للمرور:</strong> {{ $app->citizen_visible_reason }}
    </div>
  @endif

  {{-- شريط التقدم --}}
  <div class="lic-card" style="margin-bottom:16px">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
      <strong>نسبة استكمال المتطلبات</strong>
      <strong>{{ $progress['percent'] }}% ({{ $progress['done'] }} / {{ $progress['total'] }})</strong>
    </div>
    <div class="lic-progress" aria-label="نسبة الاستكمال"><span style="width:{{ $progress['percent'] }}%"></span></div>
    <ul class="lic-steps">
      <li class="{{ $progress['items']['medical'] ? 'done' : '' }}">الفحص الطبي: {{ $stateLabels[$progress['states']['medical']['state']] }}</li>
      <li class="{{ $progress['items']['theory'] ? 'done' : '' }}">الاختبار النظري: {{ $stateLabels[$progress['states']['theory']['state']] }}</li>
      <li class="{{ $progress['items']['practical'] ? 'done' : '' }}">الاختبار العملي: {{ $stateLabels[$progress['states']['practical']['state']] }}</li>
      <li class="{{ $progress['items']['extra'] ? 'done' : '' }}">البيانات الإضافية: {{ $progress['items']['extra'] ? 'مكتمل' : 'ناقص' }}</li>
      <li class="{{ $progress['items']['class'] ? 'done' : '' }}">فئة الرخصة: {{ $progress['items']['class'] ? $app->license_class : 'غير مطابقة / غير محددة' }}</li>
    </ul>
  </div>

  {{-- المرحلة الأولى: البيانات الشخصية المسترجعة (للقراءة فقط) --}}
  <div class="lic-card" style="margin-bottom:16px">
    <h2>المرحلة الأولى: البيانات الشخصية المسترجعة من السجل المدني (للقراءة فقط)</h2>
    <div class="lic-form-grid">
      <div><span class="form-label">الاسم الكامل بالعربية</span><div class="lic-ro">{{ $p['name_ar'] ?? '—' }}</div></div>
      <div><span class="form-label">الرقم الوطني</span><div class="lic-ro">{{ $p['national_id'] ?? $app->national_id }}</div></div>
      <div><span class="form-label">تاريخ الميلاد</span><div class="lic-ro">{{ $p['birth_date'] ?? '—' }}</div></div>
      <div><span class="form-label">محل الميلاد</span><div class="lic-ro">{{ $p['birth_place'] ?? '—' }}</div></div>
      <div><span class="form-label">الجنس</span><div class="lic-ro">{{ $p['gender'] ?? '—' }}</div></div>
      <div><span class="form-label">الجنسية</span><div class="lic-ro">{{ $p['nationality'] ?? '—' }}</div></div>
      <div><span class="form-label">رقم البطاقة الشخصية</span><div class="lic-ro">{{ $p['id_card_number'] ?? 'غير مسجلة' }} @if(!empty($p['id_card_status'])) ({{ $p['id_card_status'] }}) @endif</div></div>
      <div><span class="form-label">رقم الهاتف</span><div class="lic-ro">{{ $p['phone'] ?? '—' }}</div></div>
      <div><span class="form-label">البريد الإلكتروني</span><div class="lic-ro">{{ $p['email'] ?? '—' }}</div></div>
      <div><span class="form-label">العنوان المسجل</span><div class="lic-ro">{{ $p['address'] ?? 'غير مسجل في السجل' }}</div></div>
    </div>
  </div>

  {{-- المرحلة الثانية: الحقل الموحد لإدخال أكواد الاختبارات --}}
  <div class="lic-card" style="margin-bottom:16px">
    <h2>المرحلة الثانية: استرجاع نتائج الاختبارات</h2>
    @if($editable)
      <p class="muted">استخدم الحقل نفسه لإدخال كود الفحص الطبي (<code>MED-...</code>) وكود الاختبار النظري (<code>THY-...</code>) وكود الاختبار العملي (<code>PRC-...</code>). يتعرف النظام على نوع الاختبار تلقائيًا.</p>
      <form method="POST" action="{{ route('citizen.license.redeem', $app) }}" class="lic-actions" style="align-items:flex-end;margin-bottom:14px">
        @csrf
        <div class="form-group" style="flex:1;min-width:240px;margin:0">
          <label class="form-label" for="exam_code">إدخال كود اجتياز الاختبار</label>
          <input id="exam_code" name="code" class="form-control" dir="ltr" placeholder="MED-XXXXXX / THY-XXXXXX / PRC-XXXXXX" required>
        </div>
        <button type="submit" class="btn btn-primary">تحقق واسترجاع النتيجة</button>
      </form>
      @if($myCodes->isNotEmpty())
        <details style="margin-bottom:14px">
          <summary style="cursor:pointer;color:var(--primary-cyan-aa)">أكوادك المتاحة (من إشعاراتك — اضغط لعرضها ونسخها)</summary>
          <div style="margin-top:8px;display:flex;flex-wrap:wrap;gap:8px">
            @foreach($myCodes as $mc)
              <span class="lic-code" style="font-size:.95rem">{{ $mc->plain() }}</span>
            @endforeach
          </div>
        </details>
      @endif
    @endif

    <div class="lic-grid">
      @foreach(['medical', 'theory', 'practical'] as $t)
        @php $s = $progress['states'][$t]; $ex = $s['exam']; $cd = $s['code']; @endphp
        <div class="lic-card" style="box-shadow:none">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
            <h3 style="margin:0">{{ $s['label'] }}</h3>
            <span class="lic-state {{ $s['state'] }}">{{ $stateLabels[$s['state']] }}</span>
          </div>
          @if($ex && $cd)
            <dl class="lic-kv" style="grid-template-columns:7.5rem 1fr">
              <dt>الجهة</dt><dd>{{ $cd->institution->name ?? '—' }}</dd>
              <dt>المختبر</dt><dd>{{ $ex->examiner_name }}</dd>
              <dt>التاريخ</dt><dd>{{ $ex->examDate()?->format('Y-m-d') }}</dd>
              <dt>صلاحية الكود</dt><dd>{{ $cd->expires_at->format('Y-m-d') }}</dd>
              @if($t === 'medical')
                <dt>النتيجة</dt><dd>لائق طبيًا — النظر: {{ $ex->vision }} {{ $ex->uses_glasses ? '(بنظارة)' : '' }} — السمع: {{ $ex->hearing }}</dd>
              @elseif($t === 'theory')
                <dt>الدرجة</dt><dd>{{ $ex->total_score }} / 100 (قواعد: {{ $ex->traffic_rules_score }}، إشارات: {{ $ex->signs_score }}، ميكانيكا: {{ $ex->mechanics_score }}، إسعافات: {{ $ex->first_aid_score }})</dd>
              @elseif($t === 'practical')
                <dt>الفئة</dt><dd><strong>{{ $ex->license_class }}</strong></dd>
                <dt>الدرجة</dt><dd>{{ $ex->total_score }}% (تحكم: {{ $ex->vehicle_control_score }}، ركن: {{ $ex->parking_score }}، قيادة آمنة: {{ $ex->safe_driving_score }})</dd>
              @endif
            </dl>
          @else
            <p class="muted" style="margin:0">لم تُربط نتيجة صالحة بعد.</p>
          @endif
        </div>
      @endforeach
    </div>
  </div>

  {{-- المرحلة الثالثة: استكمال الحقول المسموح بتعديلها وفئة الرخصة --}}
  <div class="lic-card" style="margin-bottom:16px">
    <h2>المرحلة الثالثة: استكمال البيانات الناقصة وتحديد فئة الرخصة</h2>
    @if($editable)
      <form method="POST" action="{{ route('citizen.license.extra', $app) }}">
        @csrf
        <div class="lic-form-grid">
          <div class="form-group">
            <label class="form-label" for="license_class">فئة الرخصة المطلوبة *</label>
            <select id="license_class" name="license_class" class="form-control" required>
              <option value="">اختر الفئة</option>
              @foreach($classes as $cls)
                <option value="{{ $cls }}" @selected(old('license_class', $app->license_class) === $cls)>{{ $cls }}</option>
              @endforeach
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="name_en">الاسم الكامل بالإنجليزية *</label>
            <input id="name_en" name="name_en" class="form-control" dir="ltr" value="{{ old('name_en', $e['name_en'] ?? '') }}" placeholder="Ahmed Abdullah Al-Amri">
          </div>
          <div class="form-group">
            <label class="form-label" for="religion">الديانة *</label>
            <select id="religion" name="religion" class="form-control">
              <option value="">اختر</option>
              @foreach(['مسلم', 'غير مسلم'] as $opt)<option value="{{ $opt }}" @selected(old('religion', $e['religion'] ?? '') === $opt)>{{ $opt }}</option>@endforeach
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="marital_status">الحالة الاجتماعية *</label>
            <select id="marital_status" name="marital_status" class="form-control">
              <option value="">اختر</option>
              @foreach(['أعزب', 'متزوج', 'مطلق', 'أرمل'] as $opt)<option value="{{ $opt }}" @selected(old('marital_status', $e['marital_status'] ?? '') === $opt)>{{ $opt }}</option>@endforeach
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="profession">المهنة *</label>
            <input id="profession" name="profession" class="form-control" value="{{ old('profession', $e['profession'] ?? '') }}">
          </div>
          <div class="form-group">
            <label class="form-label" for="education_level">المستوى التعليمي *</label>
            <input id="education_level" name="education_level" class="form-control" value="{{ old('education_level', $e['education_level'] ?? '') }}">
          </div>
          <div class="form-group">
            <label class="form-label" for="blood_type">فصيلة الدم *</label>
            <select id="blood_type" name="blood_type" class="form-control">
              <option value="">اختر</option>
              @foreach(['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bt)<option value="{{ $bt }}" @selected(old('blood_type', $e['blood_type'] ?? '') === $bt)>{{ $bt }}</option>@endforeach
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="city">المدينة *</label>
            <input id="city" name="city" class="form-control" value="{{ old('city', $e['city'] ?? '') }}">
          </div>
          <div class="form-group">
            <label class="form-label" for="street">الشارع / الحي</label>
            <input id="street" name="street" class="form-control" value="{{ old('street', $e['street'] ?? '') }}">
          </div>
          <div class="form-group">
            <label class="form-label" for="alternate_phone">هاتف بديل</label>
            <input id="alternate_phone" name="alternate_phone" class="form-control" value="{{ old('alternate_phone', $e['alternate_phone'] ?? '') }}">
          </div>
        </div>
        <button type="submit" class="btn btn-outline">حفظ البيانات</button>
      </form>
    @else
      <dl class="lic-kv">
        <dt>فئة الرخصة</dt><dd>{{ $app->license_class ?? '—' }}</dd>
        @foreach($extraFields as $k => $label)
          <dt>{{ $label }}</dt><dd>{{ $e[$k] ?? '—' }}</dd>
        @endforeach
      </dl>
    @endif
  </div>

  {{-- المرحلة الرابعة: المعاينة والإقرار والإرسال / أو عرض الرخصة الصادرة --}}
  @if($editable)
    <div class="lic-card">
      <h2>المرحلة الرابعة: الإقرار وإرسال الطلب إلى الإدارة العامة للمرور</h2>
      @if($progress['missing'] !== [])
        <div class="alert alert-warning">
          <strong>متطلبات متبقية قبل الإرسال:</strong>
          <ul>@foreach($progress['missing'] as $m)<li>{{ $m }}</li>@endforeach</ul>
        </div>
      @else
        <form method="POST" action="{{ route('citizen.license.submit', $app) }}">
          @csrf
          <label style="display:flex;gap:8px;align-items:center;margin-bottom:12px">
            <input type="checkbox" name="declaration" value="1" required>
            <span>أقر بأن جميع البيانات المدخلة ونتائج الاختبارات المرتبطة بالطلب صحيحة وتخصني شخصيًا.</span>
          </label>
          <button type="submit" class="btn btn-primary btn-lg">إرسال الطلب إلى الإدارة العامة للمرور</button>
        </form>
      @endif
    </div>
  @elseif($license)
    <div class="lic-card" style="border-color:#14692f;background:#f4fbf6">
      <h2>صدرت رخصة القيادة</h2>
      <dl class="lic-kv">
        <dt>رقم الرخصة</dt><dd><strong>{{ $license->license_number }}</strong></dd>
        <dt>فئة الرخصة</dt><dd>{{ $license->license_class }}</dd>
        <dt>تاريخ الإصدار</dt><dd>{{ $license->issued_at->format('Y-m-d') }}</dd>
        <dt>تاريخ الانتهاء</dt><dd>{{ $license->expires_at->format('Y-m-d') }}</dd>
      </dl>
      <div class="lic-actions">
        @if($license->citizen_document_id)
          <a class="btn btn-primary" href="{{ route('citizen.documents.show', $license->citizen_document_id) }}">عرض الوثيقة والطباعة (PDF)</a>
        @endif
      </div>
    </div>
  @endif
</div></section>
@endsection
