@extends('documents.copies.layout')
@section('document_title','سجل داخلي لخدمة رخصة القيادة')
@section('type_note')
@if(filled($document->holder_snapshot['license_class'] ?? null))<p>فئة الرخصة {{ $document->holder_snapshot['license_class'] }}</p>@endif
<p>هذا السجل لا يمنح تصريحًا بالقيادة ولا يمثل رخصة قيادة رسمية.</p>
@endsection
