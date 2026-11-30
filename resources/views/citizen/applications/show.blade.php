@extends('layouts.public')
@section('title', 'تفاصيل الطلب - منصة الإصدار الآلي')
@section('content')
<section class="section"><div class="container"><div class="card" style="padding:1.5rem;">
  <h1>تفاصيل الطلب</h1>
  @include('components.request-details')
  @if($application->service_code === 'license-first-issue' && $application->submitted_at)
    <p><a class="btn btn-outline" href="{{ route('citizen.applications.driving-license.pdf', $application->id) }}">تحميل استمارة رخصة القيادة PDF</a></p>
    @if($application->service_fee !== null && (float) $application->service_fee > 0)
      <p><button type="button" class="btn btn-primary" data-open-payment-modal="{{ $application->id }}">تفاصيل الفاتورة والدفع التجريبي</button></p>
    @endif
  @endif
  @if($application->submitted_at && $application->charge?->status === 'paid')
    <p><a class="btn btn-outline" href="{{ route('citizen.applications.payment-receipt.pdf', $application->id) }}">تحميل سند الدفع التجريبي PDF</a></p>
  @endif
  <a href="{{ route('citizen.applications.index') }}">العودة إلى طلباتي</a>
</div></div></section>
@endsection
