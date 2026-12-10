<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>{{ $passport->application_number }}</title>
  <link rel="stylesheet" href="{{ asset('css/platform-colors.css') }}?v={{ filemtime(public_path('css/platform-colors.css')) }}">
    <style>
        body {direction:rtl;text-align:right;font-family:"DejaVu Sans",sans-serif;color:var(--text-main);margin:2rem}
        main {border:2px solid var(--primary-cyan-hover);padding:2rem}
        p {margin:.75rem 0}
        aside {font-weight:bold;color:#8a2828;margin-bottom:1rem}
    </style>
</head>
<body>
<main>
    <aside>نموذج تجريبي غير صالح للسفر</aside>
    @unless ($passport->documentRecord)<aside>مسودة – غير معتمدة</aside>@endunless
    <h1>جواز سفر تجريبي</h1>
    <p>الاسم: {{ $passport->holderName() }}</p>
    <p>تاريخ الميلاد: {{ $passport->holder_civil_snapshot['birth_date'] ?? 'غير مسجل' }}</p>
    <p>مكان الميلاد: {{ $passport->holder_civil_snapshot['birth_place'] ?? 'غير مسجل' }}</p>
    <p>مكتب الجوازات: {{ $passport->office->name }}</p>
    <p>المرجع: <span dir="ltr">{{ $passport->documentRecord?->passport_number ?? $passport->application_number }}</span></p>
    <img src="{{ $qr }}" alt="رمز التحقق التجريبي" width="120" height="120">
</main>
</body>
</html>
