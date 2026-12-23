@extends('layouts.public')
@section('title', 'الأنظمة والجهات المرتبطة - منصة الإصدار الآلي')
@section('content')
@include('licensing._head')
<section class="section"><div class="gov-container lic-wrap">
  <h1>الأنظمة والجهات المرتبطة</h1>
  <p>بوابة تجريبية تحاكي الأنظمة الخارجية المرتبطة بخدمة رخصة القيادة: المستشفيات، مراكز الاختبار النظري، ومراكز اختبار القيادة العملي. تجرى الاختبارات حضوريًا خارج بوابة المواطن، وتقتصر وظيفة هذه الأنظمة على تسجيل النتائج واعتمادها وإصدار أكواد الاجتياز.</p>
  <div class="lic-sim">هذه بوابة محاكاة تعليمية — الجهات والحسابات وأكواد الاجتياز والرسائل النصية جميعها افتراضية.</div>
  @auth
    @php $r = auth()->user()->role; @endphp
    @if(in_array($r, \App\Models\User::PARTNER_ROLES, true))
      <p><a class="btn btn-primary" href="{{ route($r.'.dashboard') }}">الانتقال إلى لوحتي ({{ \App\Services\Licensing\Partners::ROLE_LABELS[$r] }})</a></p>
    @endif
  @else
    <p><a class="btn btn-primary" href="{{ route('login') }}">تسجيل دخول الموظفين</a></p>
  @endauth
  @php $titles = ['medical' => 'نظام المستشفيات والمراكز الطبية', 'theory_center' => 'نظام مراكز الاختبار النظري', 'practical_center' => 'نظام مراكز اختبار القيادة العملي']; @endphp
  <div class="lic-grid">
    @foreach($titles as $type => $title)
      <div class="lic-card"><h2>{{ $title }}</h2>
        <ul>@foreach($institutions->where('type', $type) as $i)<li>{{ $i->name }}@if($i->city) — {{ $i->city }}@endif</li>@endforeach</ul>
        <p class="muted">{{ ['medical' => 'تسجيل الفحص الطبي واعتماده وإصدار كود MED.', 'theory_center' => 'تسجيل نتيجة الاختبار النظري وإصدار كود THY.', 'practical_center' => 'تسجيل اختبار القيادة العملي وإصدار كود PRC.'][$type] }}</p>
      </div>
    @endforeach
    <div class="lic-card"><h2>الإدارة العامة للمرور</h2><p>مراجعة طلبات الرخص (موظف المرور) والاعتماد النهائي وإصدار الرخصة (رئيس قسم الرخص).</p></div>
  </div>
</div></section>
@endsection
