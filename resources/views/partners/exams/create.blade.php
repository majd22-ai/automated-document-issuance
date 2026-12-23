@extends('layouts.public')
@section('title', 'تسجيل نتيجة اختبار - الأنظمة المرتبطة')
@section('content')
@include('licensing._head')
@php
  $titles = ['medical' => 'تسجيل نتيجة الفحص الطبي', 'theory' => 'تسجيل نتيجة الاختبار النظري', 'practical' => 'تسجيل نتيجة اختبار القيادة العملي'];
  $today = now()->format('Y-m-d');
@endphp
<section class="section"><div class="gov-container lic-wrap">
  <h1>{{ $titles[$type] }}</h1>
  <p><a href="{{ route(auth()->user()->role.'.dashboard') }}">العودة إلى اللوحة</a> / <a href="{{ route('partners.exams.index', $type) }}">سجل النتائج</a></p>

  <div class="lic-card" style="margin-bottom:16px">
    <h2>1. استرجاع بيانات المواطن من السجل المدني</h2>
    <form method="POST" action="{{ route('partners.exams.lookup', $type) }}" class="lic-actions" style="align-items:flex-end">
      @csrf
      <div class="form-group" style="flex:1;min-width:220px;margin:0">
        <label class="form-label" for="lookup_nid">الرقم الوطني للمواطن</label>
        <input id="lookup_nid" name="national_id" class="form-control" value="{{ old('national_id', $person->national_id ?? '') }}" required placeholder="مثال: 99010000901">
      </div>
      <button type="submit" class="btn btn-primary">بحث في السجل المدني</button>
    </form>

    @if($staffView)
      <hr style="margin-block:14px">
      <dl class="lic-kv">
        <dt>الاسم الكامل</dt><dd>{{ $staffView['name_ar'] }}</dd>
        <dt>الرقم الوطني</dt><dd>{{ $staffView['national_id'] }}</dd>
        <dt>تاريخ الميلاد</dt><dd>{{ $staffView['birth_date'] }}</dd>
        <dt>الجنس / الجنسية</dt><dd>{{ $staffView['gender'] }} — {{ $staffView['nationality'] }}</dd>
        <dt>البطاقة الشخصية</dt><dd>{{ $staffView['id_card_number'] ?? 'غير مسجلة' }} @if($staffView['id_card_status']) ({{ $staffView['id_card_status'] }}) @endif</dd>
      </dl>
    @endif
  </div>

  @if($person)
  <div class="lic-card">
    <h2>2. تسجيل تفاصيل الاختبار</h2>
    <form method="POST" action="{{ route('partners.exams.store', $type) }}">
      @csrf
      <input type="hidden" name="national_id" value="{{ $person->national_id }}">

      @if($type === 'medical')
        @php
          $medLabels = [
            'upper_limbs' => 'حالة الأطراف العلوية', 'lower_limbs' => 'حالة الأطراف السفلية', 'disability' => 'حالة الإعاقة',
            'vision' => 'فحص النظر', 'hearing' => 'فحص السمع', 'psychological' => 'الحالة النفسية', 'physical' => 'الحالة البدنية',
          ];
        @endphp
        <div class="lic-form-grid">
          @foreach($medLabels as $field => $label)
            <div class="form-group">
              <label class="form-label" for="{{ $field }}">{{ $label }}</label>
              <select id="{{ $field }}" name="{{ $field }}" class="form-control" required>
                @foreach($options[$field] as $opt)
                  <option value="{{ $opt }}" @selected(old($field) === $opt)>{{ $opt }}</option>
                @endforeach
              </select>
            </div>
          @endforeach
          <div class="form-group">
            <label class="form-label" for="uses_glasses">استخدام النظارات الطبية</label>
            <select id="uses_glasses" name="uses_glasses" class="form-control">
              <option value="0" @selected(old('uses_glasses') == '0')>لا</option>
              <option value="1" @selected(old('uses_glasses') == '1')>نعم</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="examined_at">تاريخ الفحص</label>
            <input type="date" id="examined_at" name="examined_at" class="form-control" value="{{ old('examined_at', $today) }}" max="{{ $today }}" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="outcome">النتيجة النهائية</label>
            <select id="outcome" name="outcome" class="form-control" required>
              <option value="fit" @selected(old('outcome') === 'fit')>لائق طبيًا</option>
              <option value="unfit" @selected(old('outcome') === 'unfit')>غير لائق طبيًا</option>
            </select>
          </div>
        </div>
      @elseif($type === 'theory')
        <p class="muted">كل محور من 25 درجة (المجموع من 100، درجة النجاح {{ config('licensing.theory_pass_mark') }} فأكثر).</p>
        <div class="lic-form-grid">
          @foreach(\App\Services\Licensing\ExamService::THEORY_FIELDS as $field => $label)
            <div class="form-group">
              <label class="form-label" for="{{ $field }}">{{ $label }} (0 - 25)</label>
              <input type="number" id="{{ $field }}" name="{{ $field }}" min="0" max="25" class="form-control" value="{{ old($field, 20) }}" required>
            </div>
          @endforeach
          <div class="form-group">
            <label class="form-label" for="tested_at">تاريخ الاختبار</label>
            <input type="date" id="tested_at" name="tested_at" class="form-control" value="{{ old('tested_at', $today) }}" max="{{ $today }}" required>
          </div>
        </div>
      @elseif($type === 'practical')
        <p class="muted">كل معيار من 10 درجات (درجة النجاح {{ config('licensing.practical_pass_mark') }}% فأكثر ولا يقل أي معيار عن {{ config('licensing.practical_min_criterion') }}).</p>
        <div class="lic-form-grid">
          <div class="form-group">
            <label class="form-label" for="license_class">فئة الرخصة المختبرة</label>
            <select id="license_class" name="license_class" class="form-control" required>
              @foreach(config('licensing.license_classes') as $cls)
                <option value="{{ $cls }}" @selected(old('license_class') === $cls)>{{ $cls }}</option>
              @endforeach
            </select>
          </div>
          @foreach(\App\Services\Licensing\ExamService::PRACTICAL_FIELDS as $field => $label)
            <div class="form-group">
              <label class="form-label" for="{{ $field }}">{{ $label }} (0 - 10)</label>
              <input type="number" id="{{ $field }}" name="{{ $field }}" min="0" max="10" class="form-control" value="{{ old($field, 8) }}" required>
            </div>
          @endforeach
          <div class="form-group">
            <label class="form-label" for="tested_at">تاريخ الاختبار</label>
            <input type="date" id="tested_at" name="tested_at" class="form-control" value="{{ old('tested_at', $today) }}" max="{{ $today }}" required>
          </div>
        </div>
      @endif

      <div class="form-group">
        <label class="form-label" for="notes">ملاحظات</label>
        <textarea id="notes" name="notes" class="form-control" rows="3">{{ old('notes') }}</textarea>
      </div>
      <div class="lic-actions">
        <button type="submit" class="btn btn-primary">حفظ النتيجة (بانتظار الاعتماد)</button>
      </div>
    </form>
  </div>
  @endif
</div></section>
@endsection
