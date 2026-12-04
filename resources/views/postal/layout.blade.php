<!doctype html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'بوابة البريد التجريبية')</title>
  <link rel="stylesheet" href="{{ asset('css/portal-theme.css') }}?v={{ filemtime(public_path('css/portal-theme.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/postal-network.css') }}">
  <link rel="stylesheet" href="{{ asset('css/service-banner.css') }}?v={{ filemtime(public_path('css/service-banner.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/icons.css') }}?v={{ filemtime(public_path('css/icons.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/absher-portal.css') }}?v={{ filemtime(public_path('css/absher-portal.css')) }}">
</head>
<body class="postal-page gov-inner-page">
@include('components.public-header')
<main class="postal-shell">
  <header><h1>بوابة موظفي البريد — صنعاء</h1><p class="postal-demo">بيانات تجريبية — محاكاة تعليمية مستقلة؛ ليست خدمة رسمية للبريد اليمني ولا تأكيداً لمواقع فروعه.</p></header>
  @if($errors->any())<div role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
  @yield('content')
</main></body></html>
