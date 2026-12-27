@extends('layouts.public')
@section('title', 'تفاصيل نتيجة الاختبار - الأنظمة المرتبطة')
@section('content')
@include('licensing._head')
@php
  $names = ['medical' => 'الفحص الطبي', 'theory' => 'الاختبار النظري', 'practical' => 'اختبار القيادة العملي'];
  $positive = $exam->isPositive();
@endphp
<section class="section"><div class="gov-container lic-wrap">
  <h1>تفاصيل نتيجة {{ $names[$type] }} #{{ $exam->id }}</h1>
  <p><a href="{{ route(auth()->user()->role.'.dashboard') }}">العودة إلى اللوحة</a> / <a href="{{ route('partners.exams.index', $type) }}">سجل النتائج</a></p>

  @if($revealed)
    <div class="lic-card" style="border-color:var(--primary-gold);background:#fffdf0;margin-bottom:16px">
      <h2>كود الاجتياز الإلكتروني الصادر</h2>
      <p>أُرسل هذا الكود تلقائيًا إلى إشعارات المواطن ورسائل SMS المحاكاة:</p>
      <div class="lic-code">{{ $revealed }}</div>
      @if($code)<p class="muted" style="margin-top:8px">صالح حتى: {{ $code->expires_at->format('Y/m/d') }}</p>@endif
    </div>
  @endif

  <div class="lic-grid">
    <div class="lic-card">
      <h2>بيانات المواطن والجهة</h2>
      <dl class="lic-kv">
        <dt>اسم المواطن</dt><dd>{{ $person->name ?? '—' }}</dd>
        <dt>الرقم الوطني</dt><dd>{{ $exam->national_id }}</dd>
        <dt>الجهة المصدرة</dt><dd>{{ $exam->institution->name ?? '—' }}</dd>
        <dt>المختبر / الطبيب</dt><dd>{{ $exam->examiner_name }}</dd>
        <dt>تاريخ الاختبار</dt><dd>{{ $exam->examDate()?->format('Y-m-d') }}</dd>
        <dt>حالة السجل</dt><dd>{{ $exam->status === 'approved' ? 'معتمد' : 'بانتظار الاعتماد' }}</dd>
        @if($exam->approved_at)<dt>تاريخ الاعتماد</dt><dd>{{ $exam->approved_at->format('Y-m-d H:i') }}</dd>@endif
        <dt>النتيجة النهائية</dt>
        <dd><span class="badge {{ $positive ? 'badge-success' : 'badge-danger' }}">{{ $type === 'medical' ? ($positive ? 'لائق طبيًا' : 'غير لائق طبيًا') : ($positive ? 'ناجح' : 'راسب') }}</span></dd>
      </dl>
    </div>

    <div class="lic-card">
      <h2>تفاصيل التقييم</h2>
      <dl class="lic-kv">
        @if($type === 'medical')
          <dt>الأطراف العلوية</dt><dd>{{ $exam->upper_limbs }}</dd>
          <dt>الأطراف السفلية</dt><dd>{{ $exam->lower_limbs }}</dd>
          <dt>الإعاقة</dt><dd>{{ $exam->disability }}</dd>
          <dt>فحص النظر</dt><dd>{{ $exam->vision }} ({{ $exam->uses_glasses ? 'يستخدم نظارة' : 'بدون نظارة' }})</dd>
          <dt>فحص السمع</dt><dd>{{ $exam->hearing }}</dd>
          <dt>الحالة النفسية</dt><dd>{{ $exam->psychological }}</dd>
          <dt>الحالة البدنية</dt><dd>{{ $exam->physical }}</dd>
        @elseif($type === 'theory')
          @foreach(\App\Services\Licensing\ExamService::THEORY_FIELDS as $f => $label)
            <dt>{{ $label }}</dt><dd>{{ $exam->{$f} }} / 25</dd>
          @endforeach
          <dt>الدرجة النهائية</dt><dd><strong>{{ $exam->total_score }} / 100</strong></dd>
        @elseif($type === 'practical')
          <dt>فئة الرخصة المختبرة</dt><dd><strong>{{ $exam->license_class }}</strong></dd>
          @foreach(\App\Services\Licensing\ExamService::PRACTICAL_FIELDS as $f => $label)
            <dt>{{ $label }}</dt><dd>{{ $exam->{$f} }} / 10</dd>
          @endforeach
          <dt>الدرجة النهائية</dt><dd><strong>{{ $exam->total_score }}%</strong></dd>
        @endif
        @if($exam->notes)<dt>ملاحظات</dt><dd>{{ $exam->notes }}</dd>@endif
      </dl>
    </div>
  </div>

  <div class="lic-card">
    <h2>الاعتماد وكود الاجتياز</h2>
    @if($exam->status === 'pending_approval')
      @can('approve', $exam)
        <p>{{ $positive ? 'اعتماد هذه النتيجة سيصدر كود اجتياز فريد للمواطن ويرسل إشعارًا لحسابه.' : 'اعتماد هذه النتيجة سيحفظها كراسب/غير لائق دون إصدار كود اجتياز.' }}</p>
        <form method="POST" action="{{ route('partners.exams.approve', [$type, $exam->id]) }}">
          @csrf
          <button type="submit" class="btn btn-primary">اعتماد النتيجة{{ $positive ? ' وإصدار الكود' : '' }}</button>
        </form>
      @else
        <p class="muted">هذه النتيجة بانتظار اعتماد الموظف المختص.</p>
      @endcan
    @elseif($code)
      <dl class="lic-kv">
        <dt>الكود الصادر</dt><dd><span class="lic-code">{{ $code->plain() }}</span></dd>
        <dt>حالة الكود</dt><dd>{{ ['active' => 'نشط', 'used' => 'مستخدم', 'revoked' => 'ملغى'][$code->status] ?? $code->status }}</dd>
        <dt>تاريخ الإصدار</dt><dd>{{ $code->issued_at->format('Y-m-d H:i') }}</dd>
        <dt>تاريخ الانتهاء</dt><dd>{{ $code->expires_at->format('Y-m-d') }} @if($code->isExpired()) <span class="badge badge-danger">منتهي</span> @endif</dd>
      </dl>
      @can('manage', $exam)
        @if($code->status === 'active')
          <form method="POST" action="{{ route('partners.codes.revoke', $code->id) }}" style="margin-top:12px">
            @csrf
            <button type="submit" class="btn btn-danger">إلغاء الكود</button>
          </form>
        @endif
      @endcan
    @else
      <p class="muted">اعتُمدت النتيجة بدون إصدار كود لأن المواطن لم يجتز الاختبار.</p>
    @endif
  </div>
</div></section>
@endsection
