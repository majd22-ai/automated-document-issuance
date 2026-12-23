@extends('layouts.public')
@section('title', 'طلباتي - منصة الإصدار الآلي')
@section('content')
<section class="section"><div class="container">
  <h1>طلباتي</h1>
  @include('components.request-filters')
  <a href="{{ route('citizen.dashboard') }}">العودة إلى بياناتي</a>
  @if($applications->isEmpty())
    <div class="card ops-card" style="padding:2rem;">
        <div class="empty-state empty-state--first-use">
            <span class="empty-state-icon" aria-hidden="true">📋</span>
            <p class="empty-state-text">لا توجد طلبات مطابقة للتصفية.</p>
            <a href="{{ route('citizen.applications.create') }}" class="btn btn-primary empty-state-action">بدء خدمة جديدة</a>
            <p class="empty-state-hint">يمكنك تعديل الفلاتر أو مسحها لعرض جميع الطلبات.</p>
        </div>
    </div>
  @else
    @include('components.citizen-requests')
  @endif
</div></section>
@endsection
