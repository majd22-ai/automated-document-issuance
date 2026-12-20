@extends('errors.layout')

@section('code', '404')
@section('title', 'الصفحة غير موجودة')
@section('message', 'الرابط الذي طلبته غير متاح أو ربما تم نقله. تأكد من صحة العنوان أو عد إلى الصفحة الرئيسية لاستعراض الخدمات المتاحة.')
@section('extra_action')
  <a href="{{ url()->previous(url('/')) }}" class="btn btn-outline">الرجوع للخلف</a>
@endsection
