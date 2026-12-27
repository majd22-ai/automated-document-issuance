@extends('layouts.public')
@section('title', 'سجل النتائج - الأنظمة المرتبطة')
@section('content')
@include('licensing._head')
<section class="section"><div class="gov-container lic-wrap">
  <h1>سجل النتائج</h1>
  <form method="GET" class="lic-actions"><select name="status" class="form-control" style="max-width:220px"><option value="">كل الحالات</option><option value="pending_approval" @selected(request('status')==='pending_approval')>بانتظار الاعتماد</option><option value="approved" @selected(request('status')==='approved')>معتمد</option></select><button class="btn btn-outline">تصفية</button></form>
  @include('partners.exams._table', ['exams' => $exams, 'type' => $type])
  {{ $exams->links() }}
</div></section>
@endsection
