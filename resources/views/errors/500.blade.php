@extends('errors.layout')

@section('code', '500')
@section('title', 'حدث خطأ داخلي في الخادم')
@section('message', 'نعتذر، واجه النظام مشكلة غير متوقعة أثناء معالجة طلبك. يرجى المحاولة مرة أخرى بعد قليل أو العودة إلى الصفحة الرئيسية.')
@section('extra_action')
  <a href="{{ url()->current() }}" class="btn btn-outline">إعادة المحاولة</a>
@endsection
