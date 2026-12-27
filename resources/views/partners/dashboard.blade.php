@extends('layouts.public')
@section('title', 'لوحة '.$roleLabel.' - الأنظمة المرتبطة')
@section('content')
@include('licensing._head')
@php $names = ['medical' => 'الفحص الطبي', 'theory' => 'الاختبار النظري', 'practical' => 'اختبار القيادة العملي']; @endphp
<section class="section"><div class="gov-container lic-wrap">
  <h1>لوحة {{ $roleLabel }}</h1>
  <p>{{ $institution->name }} — نظام {{ $names[$type] }} (محاكاة)</p>
  <div class="lic-grid">
    <div class="lic-card"><h3>بانتظار الاعتماد</h3><div class="lic-stat">{{ $stats['pending'] }}</div></div>
    <div class="lic-card"><h3>نتائج معتمدة</h3><div class="lic-stat">{{ $stats['approved'] }}</div></div>
    <div class="lic-card"><h3>أكواد صادرة</h3><div class="lic-stat">{{ $stats['codes'] }}</div></div>
  </div>
  <div class="lic-actions">
    @if($canRecord)<a class="btn btn-primary" href="{{ route('partners.exams.create', $type) }}">تسجيل نتيجة جديدة</a>@endif
    <a class="btn btn-outline" href="{{ route('partners.exams.index', $type) }}">سجل النتائج</a>
  </div>
  <h2>آخر النتائج</h2>
  @include('partners.exams._table', ['exams' => $recent, 'type' => $type])
</div></section>
@endsection
