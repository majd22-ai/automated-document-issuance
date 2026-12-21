@extends('layouts.public')
@section('title','تفاصيل الوثيقة والاستلام')
@section('content')
@php
  $prefix = auth()->user()->role==='citizen'?'citizen':'employee';
  $delivery = $document->delivery;
  $renewal = $document->application && \App\Services\DocumentRenewal::applies($document->application);
  $replacement = $document->holder_snapshot["replacement"] ?? false;
  $isIdentityRenewal = in_array($document->application?->service_code, ['identity-renewal', 'identity-lost'], true);
  $identityDelivery = $document->application && \App\Services\Identity\IdentityJourney::applies($document->application);
  $identityDeliveryNext = match($delivery?->status) {
    'ready' => ['preparing'],
    'preparing' => ['failed', ...($delivery->method==='pickup'?['delivered']:['out_for_delivery'])],
    'out_for_delivery' => ['delivered','failed','returned'],
    'failed','returned' => ['ready'],
    default => [],
  };
@endphp
<section class="section"><div class="container"><div class="ops-page-head"><h1>تفاصيل الوثيقة والاستلام</h1><p class="ops-help">راجع حالة الوثيقة وتاريخها، ثم تابع النسخة الإلكترونية وطريقة الاستلام والإجراءات المتاحة.</p></div>@include('operations.messages')
<div class="card ops-card" style="padding:1.5rem"><p>سجل داخلي للمنصة الأكاديمية؛ لا يمثل وثيقة حكومية معتمدة.</p><dl><dt>نوع الوثيقة</dt><dd>{{ $document->document_type }}</dd><dt>رقم الوثيقة الداخلي</dt><dd dir="ltr">{{ $document->document_number }}</dd><dt>حالة الوثيقة</dt><dd>{{ $document->validityLabel() }}</dd><dt>الإصدار</dt><dd>{{ $document->issued_at?->format('Y-m-d')??'غير مسجل' }}</dd><dt>الانتهاء</dt><dd>{{ $document->expires_at?->format('Y-m-d')??'لا يوجد تاريخ انتهاء مسجل' }}</dd><dt>الطلب</dt><dd>{{ $document->application?->reference??'سجل تاريخي' }} — {{ $document->application?->statusLabel() }}</dd></dl>
@if($document->document_type_code === 'birth_certificate' && $document->birthCertificate)<p>رقم نموذج شهادة الميلاد التجريبي: <span dir="ltr">{{ $document->birthCertificate->certificate_number }}</span></p>@endif
@if($document->previousDocument)<p>{{ $replacement ? "بدل فاقد للبطاقة السابقة" : "تجديد للوثيقة السابقة" }}: {{ $document->previousDocument->document_number }}. تم حفظ سجلها التاريخي.</p>@endif
@if($document->successor)<p>الوثيقة اللاحقة <bdi>{{ $document->successor->document_number }}</bdi></p>@endif
<div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-block:1rem;">
@if(isset($latestPdf) && $latestPdf || ($document->document_type_code === 'birth_certificate' && $document->birthCertificate) || ($document->issuance_rules['electronic_copy'] ?? 'none') !== 'none')
  <a class="btn btn-primary" href="{{ route($prefix.'.documents.preview', $document->id) }}" target="_blank" rel="noopener">معاينة الوثيقة (PDF)</a>
@endif
@can('download',$document) @if((isset($latestPdf) && $latestPdf) || ($document->issuance_rules['electronic_copy']??'none')!=='none' || ($document->document_type_code === 'birth_certificate'))<a class="btn btn-outline" href="{{ route($prefix.'.documents.download',$document->id) }}">{{ ($document->document_type_code === 'birth_certificate' || (isset($latestPdf) && $latestPdf) || $renewal) ? 'تنزيل ملف PDF التجريبي' : 'تنزيل النسخة الإلكترونية الداخلية القابلة للطباعة' }}</a>@endif @endcan
</div>
@if($document->verification_token_hash)
  <p class="ops-help">تحتوي هذه الوثيقة على رمز تحقق إلكتروني موحد داخل ملف PDF، وحالة التحقق الحالية مرتبطة بسجل الوثيقة في المنصة.</p>
@elseif($document->verification_revoked_at)
  <p class="ops-help">تم إلغاء صلاحية رمز التحقق الإلكتروني لهذه الوثيقة بتاريخ <bdi>{{ $document->verification_revoked_at->format('Y-m-d H:i') }}</bdi>.</p>
@endif
@if($isIdentityRenewal && $document->issued_by && $document->status === 'active')
  <a class="btn btn-primary" href="{{ route($prefix.'.documents.electronic-card', $document->id) }}">{{ auth()->user()->role === 'employee' ? 'عرض وطباعة البطاقة الإلكترونية' : 'عرض البطاقة الإلكترونية' }}</a>
@endif
@if($replacement && auth()->user()->role === "citizen")<p><a class="btn btn-primary" href="{{ route('citizen.documents.identity-card.pdf', $document) }}">تنزيل بطاقة بدل الفاقد PDF</a></p>@endif
@if($delivery && !$isIdentityRenewal)<h2>الاستلام والتسليم</h2><p>{{ $delivery->label() }}</p><p>الطريقة: {{ ['pickup'=>'استلام شخصي','address'=>'توصيل لعنوان'][$delivery->method]??'لم تحدد' }}</p>@if($delivery->center)<p>المركز: {{ $delivery->center }}</p>@endif
@can('chooseDelivery',$document) @if($delivery->address)<p>عنوانك المسجل: {{ $delivery->address }}</p>@endif @endcan
@if($delivery->delivered_at)<p>تاريخ التسليم: {{ $delivery->delivered_at->format('Y-m-d H:i') }}</p>@endif
@can('chooseDelivery',$document) @if(!$replacement && !$renewal && in_array($delivery->status,['awaiting_choice','ready']) && $document->status==='active')
<form method="POST" action="{{ route($prefix.'.documents.delivery.choose',$document->id) }}" style="margin-block:1.5rem">@csrf @include('documents.command-fields')
<h3>اختيار طريقة الاستلام</h3><label for="document-method" style="display:block;margin-block:1rem .4rem">الطريقة</label><select class="form-control" id="document-method" name="method" required>@foreach($document->issuance_rules['delivery']['methods']??[] as $method)<option value="{{ $method }}">{{ $method==='pickup'?'استلام شخصي':'توصيل داخلي لعنوان' }}</option>@endforeach</select>
@if(in_array('pickup',$document->issuance_rules['delivery']['methods']??[]))<label for="document-center" style="display:block;margin-block:1rem .4rem">مركز الاستلام الشخصي (لهذه الطريقة فقط)</label><select class="form-control" id="document-center" name="center"><option value="">لا ينطبق عند التوصيل</option>@foreach($document->issuance_rules['delivery']['centers']??[] as $center)<option value="{{ $center }}">{{ $center }}</option>@endforeach</select>@endif
@if(in_array('address',$document->issuance_rules['delivery']['methods']??[]))<label for="document-address" style="display:block;margin-block:1rem .4rem">العنوان (للتوصيل فقط، اتركه فارغًا للاستلام الشخصي)</label><textarea class="form-control" id="document-address" name="address" minlength="10" maxlength="1000"></textarea>@endif
<div style="margin-block-start:1rem"><button class="btn btn-primary">حفظ طريقة الاستلام</button></div></form>@endif @endcan
@can('updateDelivery',$document) @if($delivery->status!=='delivered' && $document->status==='active')
<form method="POST" action="{{ route('employee.documents.delivery.status',$document->id) }}">@csrf @include('documents.command-fields')<h3>تسجيل إجراء التسليم</h3><label for="document-delivery-state" style="display:block;margin-block:1rem .4rem">الحالة التالية</label><select class="form-control" id="document-delivery-state" name="status">@foreach(\App\Models\DocumentDelivery::LABELS as $value=>$label) @if($value!=='awaiting_choice' && (!$identityDelivery || in_array($value, $identityDeliveryNext, true)))<option value="{{ $value }}">{{ $label }}</option>@endif @endforeach</select><label for="delivery-reason" style="display:block;margin-block:1rem .4rem">سبب الفشل أو الإرجاع أو إعادة التجهيز</label><input class="form-control" id="delivery-reason" name="reason" minlength="3" maxlength="500"><label for="delivery-proof" style="display:block;margin-block:1rem .4rem">رقم الطلب (مطلوب لتأكيد التسليم)</label><input class="form-control" id="delivery-proof" name="proof_reference" minlength="3" maxlength="150">@if($replacement || $renewal)<label for="delivery-recipient">اسم المواطن المستلم شخصيًا</label><input class="form-control" id="delivery-recipient" name="recipient_name" maxlength="200">@endif<p>أدخل رقم الطلب الذي استلمه المواطن.</p><div style="margin-block-start:1rem"><button class="btn btn-primary">تسجيل الحالة</button></div></form>@endif @endcan
@endif
@can('regenerate',$document) @if(($document->issuance_rules['electronic_copy']??'none')!=='none')<form method="POST" action="{{ route('employee.documents.regenerate',$document->id) }}">@csrf @include('documents.command-fields')<h3>إعادة إنشاء النسخة الإلكترونية</h3><label for="copy-reason" style="display:block;margin-block:1rem .4rem">السبب الداخلي</label><input class="form-control" id="copy-reason" name="reason" minlength="3" maxlength="500" required><div style="margin-block-start:1rem"><button class="btn btn-outline">إنشاء نسخة جديدة وحفظ التاريخ</button></div></form>@endif @endcan
</div><section class="card ops-card" style="padding:1.5rem;margin-block:1rem"><h2>سجل الإصدار والتسليم</h2>@forelse($document->events as $event)<article><h3>{{ $event->label() }}</h3><p>{{ $event->occurred_at->format('Y-m-d H:i') }} @if($event->action==='delivery_status') — {{ \App\Models\DocumentDelivery::LABELS[$event->to_status]??'' }} @endif</p>@if(auth()->user()->role==='employee' && $event->reason)<p>{{ $event->reason }}</p>@endif</article>@empty<p>لا توجد عمليات إصدار مسجلة لهذا السجل التاريخي.</p>@endforelse</section>
<p>التجديد يبدأ من خدمة التجديد المعتمدة في بوابة الخدمات، ويحتاج طلبًا ومراجعة مستقلين.</p><a href="{{ auth()->user()->role==='citizen'?route('citizen.digital-documents'):route('employee.issuance.index') }}">العودة للقائمة</a></div></section>
@endsection
