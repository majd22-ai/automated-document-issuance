@extends('layouts.public')
@section('title','إصدار سجل الوثيقة')
@section('content')
<section class="section"><div class="container"><div class="ops-page-head"><h1>مراجعة الإصدار</h1><p class="ops-help">راجع المتطلبات والوثيقة الحالية أولًا، ثم نفذ إجراء الإصدار المتاح وفق صلاحياتك.</p></div>@include('operations.messages')@include('components.request-details')
@include('components.requirements-result',['requirementsResult'=>$report->toArray()])
@if($application->identityDocumentReview && $application->identityDocumentReview->status !== \App\Models\IdentityDocumentReview::STATUS_REVIEW_COMPLETED)
  <div class="alert alert-danger" role="alert">
    معاينة الوثيقة قبل الطباعة لم تُعتمد بعد (الحالة: {{ $application->identityDocumentReview->status_label }}).
    <a href="{{ route('employee.applications.document-preview', ['application' => $application->id, 'citizen_id' => $application->user_id]) }}">افتح المعاينة لاعتمادها</a>
  </div>
@endif
<p>الإصدار هنا سجل داخلي أكاديمي، ولا يمنح اعتمادًا حكوميًا. يلزم إعداد مدة الصلاحية وطرق الاستلام من المسؤول قبل الإصدار.</p>
@if($application->issuedDocument)<a class="btn btn-primary" href="{{ route('employee.documents.show',$application->issuedDocument->id) }}" data-issuance-confirmed="{{ $application->id }}">{{ $application->service_code === 'identity-renewal' ? 'عرض الوثيقة والبطاقة الإلكترونية' : 'عرض الوثيقة الصادرة وتسليمها' }}</a>
@elseif($application->status==='approved')
@php
    $checkingIssuance = request()->query('issuance_check') === '1';
    $issuanceUnknownMessage = 'نتيجة الإصدار غير معروفة. تحقّق من الحالة قبل إعادة المحاولة. غياب الوثيقة في صفحة التحقق لا يعني أن المحاولة السابقة فشلت.';
    $rejectedIssuanceToken = old('operation_token');
@endphp
<form class="card ops-card" style="padding:1.5rem" method="POST" action="{{ route('employee.issuance.store',$application->id) }}"
    data-ops-issuance="{{ $application->id }}"
    @if($errors->any() && is_string($rejectedIssuanceToken)) data-issuance-rejected="{{ $rejectedIssuanceToken }}" @endif>
@csrf
<input type="hidden" name="operation_token" value="{{ \Illuminate\Support\Str::uuid() }}"><input type="hidden" name="expected_version" value="{{ $application->review_version }}"><input type="hidden" name="expected_rules_version" value="{{ $application->service->rules_version }}"><input type="hidden" name="expected_fingerprint" value="{{ $fingerprint }}">
@if($application->service->operation==='renewal')<label for="previous-document" style="display:block;margin-block:1rem .4rem">الوثيقة السابقة المطلوب تجديدها</label><select class="form-control" id="previous-document" name="previous_document_id" required>@foreach($previous as $document)@continue($application->identityCardForm?->isRenewal() && $document->id !== (int) data_get($application->identityCardForm->data,'previous_document_id'))<option value="{{ $document->id }}">{{ $document->document_number }} — {{ $document->validityLabel() }} — {{ $document->expires_at?->format('Y-m-d') }}</option>@endforeach</select>@endif
<div style="margin-block-start:1rem"><button class="btn btn-primary" type="submit" @disabled($checkingIssuance)>إصدار السجل والنسخة الداخلية</button></div>
<p class="ops-help" data-issuance-status data-unknown-message="{{ $issuanceUnknownMessage }}" role="status" aria-atomic="true">{{ $checkingIssuance ? $issuanceUnknownMessage : '' }}</p>
<a href="{{ route('employee.issuance.review', ['id' => $application->id, 'issuance_check' => '1']) }}" data-issuance-check @if(!$checkingIssuance) hidden @endif>تحقّق من حالة الإصدار</a>
</form>
@else<p>الطلب لم يصل إلى الاعتماد النهائي.</p>@endif<a href="{{ route('employee.issuance.index') }}">العودة إلى قائمة الإصدار</a></div></section>
@endsection
