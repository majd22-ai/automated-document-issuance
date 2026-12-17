<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<style>
  body {
    font-family: xbriyaz, dejavusans, sans-serif;
    direction: rtl;
    text-align: right;
    color: #132a2e;
    margin: 0;
    padding: 0;
  }
  table {
    width: 100%;
    border-collapse: collapse;
  }
  .ltr {
    direction: ltr;
    unicode-bidi: embed;
    text-align: left;
  }
  .notice-bar {
    background-color: #fdf2f2;
    border: 1px solid #b91c1c;
    color: #991b1b;
    text-align: center;
    font-weight: bold;
  }
</style>
@yield('styles')
</head>
<body>
@yield('content')
</body>
</html>
