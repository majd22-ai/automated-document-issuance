@extends('errors.layout')

@section('code', '403')
@section('title', 'غير مصرّح بالوصول')
@section('message', 'عذرًا، لا تملك الصلاحية اللازمة لعرض هذه الصفحة أو تنفيذ هذا الإجراء. إذا كنت تعتقد أن ذلك خطأ، تواصل مع مدير النظام أو عد إلى حسابك.')
@section('extra_action')
  <a href="{{ url('/login') }}" class="btn btn-outline">تسجيل الدخول بحساب آخر</a>
@endsection
