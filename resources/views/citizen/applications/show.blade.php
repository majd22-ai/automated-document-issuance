@extends('layouts.public')
@section('title', 'تفاصيل الطلب - منصة الإصدار الآلي')
@section('content')
<section class="section"><div class="container"><div class="card" style="padding:1.5rem;">
  <h1>تفاصيل الطلب</h1>
  @include('components.request-details')
  @if(\App\Services\DocumentRenewal::applies($application) && $application->charge?->status === 'due')
    <p>رقم فاتورة التجديد <bdi>{{ $application->charge->invoice_number }}</bdi></p>
    <a class="btn btn-primary" href="{{ route('citizen.demo-postal.show', ['invoice' => $application->charge->invoice_number]) }}">الدفع في مكتب البريد التجريبي</a>
  @endif
  @if(\App\Services\DocumentRenewal::applies($application) && $application->issuedDocument)
    <a class="btn btn-outline" href="{{ route('citizen.documents.show', $application->issuedDocument) }}">عرض الوثيقة المجددة</a>
  @endif
  @if(in_array($application->service_code, ['identity-renewal', 'identity-lost'], true) && $application->issuedDocument && $application->issuedDocument->issued_by && $application->issuedDocument->status === 'active')
    <a class="btn btn-primary" href="{{ route('citizen.documents.electronic-card', $application->issuedDocument) }}">عرض البطاقة الإلكترونية</a>
    <a class="btn btn-outline" href="{{ route('citizen.documents.show', $application->issuedDocument) }}">تفاصيل الوثيقة</a>
  @endif
  @if($application->service_code === 'license-first-issue' && $application->submitted_at)
    <p><a class="btn btn-outline" href="{{ route('citizen.applications.driving-license.pdf', $application->id) }}">تحميل استمارة رخصة القيادة PDF</a></p>
    @if($application->service_fee !== null && (float) $application->service_fee > 0)
      <p><button type="button" class="btn btn-primary" data-open-payment-modal="{{ $application->id }}">تفاصيل الفاتورة والدفع التجريبي</button></p>
    @endif
  @endif
  @if($application->service_code === 'identity-lost' && $application->charge?->status === 'due')
    <p>رقم الفاتورة <bdi>{{ $application->charge->invoice_number }}</bdi></p>
    <button type="button" class="btn btn-primary" data-open-payment-modal="{{ $application->id }}">الدفع بمحفظة جيب أو جوالي</button>
    <a class="btn btn-outline" href="{{ route('citizen.dashboard', ['tools' => 'citizen-postal', 'invoice' => $application->charge->invoice_number]) }}">مكتب البريد التجريبي</a>
  @endif
  @if($application->service_code === 'identity-lost' && $application->issuedDocument)
    <a class="btn btn-outline" href="{{ route('citizen.documents.show', $application->issuedDocument) }}">عرض البطاقة وحالة التسليم</a>
  @endif
  @if($application->submitted_at && $application->charge?->status === 'paid')
    <p><a class="btn btn-outline" href="{{ route('citizen.applications.payment-receipt.pdf', $application->id) }}">تحميل سند الدفع التجريبي PDF</a></p>
  @endif
  <a href="{{ route('citizen.applications.index') }}">العودة إلى طلباتي</a>
</div></div></section>
@endsection
