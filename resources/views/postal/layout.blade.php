<!doctype html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'بوابة البريد التجريبية')</title>
  <link rel="stylesheet" href="{{ asset('css/platform-colors.css') }}?v={{ filemtime(public_path('css/platform-colors.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/postal-network.css') }}?v={{ filemtime(public_path('css/postal-network.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/service-banner.css') }}?v={{ filemtime(public_path('css/service-banner.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/operations-workspace.css') }}?v={{ filemtime(public_path('css/operations-workspace.css')) }}">
</head>
<body class="postal-page">
<a class="postal-skip-link" href="#main-content">تجاوز إلى المحتوى الرئيسي</a>
@php
  $serviceBanner = [
    'title' => trim(strip_tags($__env->yieldContent('title', 'بوابة البريد التجريبية'))),
    'subtitle' => 'بوابة موظفي البريد — خدمات شبكة البريد التجريبية',
    'agency' => 'assets/images/banner/moi-logo.webp', 'agencyAlt' => 'شعار وزارة الداخلية',
    'document' => 'assets/images/banner/unified-issuance-building.webp', 'documentAlt' => 'مبنى مجمع الإصدار الآلي الموحد',
  ];
@endphp
@include('components.service-banner')
<main id="main-content" class="postal-shell" tabindex="-1">
  <header><h1>بوابة موظفي البريد — صنعاء</h1><p class="postal-demo">بيانات تجريبية — محاكاة تعليمية مستقلة؛ ليست خدمة رسمية للبريد اليمني ولا تأكيداً لمواقع فروعه.</p></header>
  @if($errors->any())<div role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
  @yield('content')
</main>
@stack('scripts')
<script src="{{ asset('js/ux-polish.js') }}?v={{ filemtime(public_path('js/ux-polish.js')) }}" defer></script>
@if(isset($errors) && $errors->any())
  <script src="{{ asset('js/form-errors.js') }}?v={{ filemtime(public_path('js/form-errors.js')) }}"
          data-form-errors="{{ json_encode($errors->messages(), JSON_INVALID_UTF8_SUBSTITUTE) }}" defer></script>
@endif
</body></html>
