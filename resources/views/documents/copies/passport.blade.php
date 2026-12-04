@extends('documents.copies.layout')
@section('document_title','سجل داخلي لخدمة جواز السفر')
@section('type_note')
@if($identityPhoto ?? null)<p><img src="{{ $identityPhoto }}" alt="الصورة الشخصية" style="width:90px;height:auto"></p>@endif
<p>هذا السجل لا يصلح للسفر أو العبور ولا يمثل جواز سفر رسميًا.</p>
@endsection
