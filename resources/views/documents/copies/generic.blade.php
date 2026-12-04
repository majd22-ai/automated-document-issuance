@extends('documents.copies.layout')
@section('document_title', 'سجل داخلي للوثيقة: ' . $document->document_type)
@section('type_note')
<p>نسخة إلكترونية داخلية صادرة عبر البوابة الوطنية الموحدة لخدمة: {{ $document->document_type }}.</p>
@endsection
