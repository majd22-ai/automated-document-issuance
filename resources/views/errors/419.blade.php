@extends('errors.layout')

@section('code', '419')
@section('title', 'انتهت صلاحية الجلسة')
@section('message', 'انتهت صلاحية رمز الأمان للجلسة بسبب طول مدة الانتظار. حدّث الصفحة أو أعد المحاولة من جديد لحماية بياناتك.')
@section('extra_action')
  <a href="{{ url()->current() }}" class="btn btn-outline">إعادة تحميل الصفحة</a>
@endsection
