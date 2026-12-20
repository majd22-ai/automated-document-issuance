<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex,nofollow">
  <title>@yield('code') — @yield('title') | منصة الإصدار الآلي للوثائق الرسمية</title>
  <style>
    :root {
      --bg: #f5f7f9;
      --surface: #ffffff;
      --ink: #162a35;
      --muted: #526672;
      --accent: #0f6f8a;
      --accent-hover: #0b566c;
      --gold: #c9a63a;
      --border: #dce5ea;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      min-height: 100vh;
      font-family: 'Cairo', 'Segoe UI', Tahoma, sans-serif;
      background: linear-gradient(180deg, #eef4f7 0%, var(--bg) 100%);
      color: var(--ink);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 24px;
    }
    .error-card {
      width: min(560px, 100%);
      background: var(--surface);
      border: 1px solid var(--border);
      border-top: 5px solid var(--gold);
      border-radius: 14px;
      padding: 40px 32px;
      text-align: center;
      box-shadow: 0 12px 36px rgba(22, 42, 53, 0.08);
    }
    .error-brand {
      font-size: 13px;
      font-weight: 700;
      color: var(--accent);
      margin-bottom: 18px;
      letter-spacing: 0.2px;
    }
    .error-code {
      font-size: clamp(52px, 10vw, 76px);
      font-weight: 800;
      line-height: 1;
      color: var(--ink);
      margin: 0 0 12px;
    }
    .error-title {
      font-size: 22px;
      font-weight: 700;
      margin: 0 0 12px;
    }
    .error-message {
      font-size: 15px;
      line-height: 1.85;
      color: var(--muted);
      margin: 0 0 28px;
    }
    .error-actions {
      display: flex;
      flex-wrap: wrap;
      gap: 12px;
      justify-content: center;
    }
    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-height: 44px;
      padding: 10px 22px;
      border-radius: 8px;
      font-size: 14px;
      font-weight: 700;
      text-decoration: none;
      cursor: pointer;
      border: 1px solid transparent;
      transition: background-color 0.15s ease, color 0.15s ease;
    }
    .btn-primary {
      background: var(--accent);
      color: #fff;
    }
    .btn-primary:hover, .btn-primary:focus-visible {
      background: var(--accent-hover);
      outline: 2px solid var(--gold);
      outline-offset: 2px;
    }
    .btn-outline {
      background: #fff;
      color: var(--ink);
      border-color: var(--border);
    }
    .btn-outline:hover, .btn-outline:focus-visible {
      background: #f0f5f7;
      outline: 2px solid var(--accent);
      outline-offset: 2px;
    }
  </style>
</head>
<body>
  <main class="error-card" role="main">
    <div class="error-brand">منصة الإصدار الآلي للوثائق الرسمية</div>
    <p class="error-code" aria-label="رمز الخطأ @yield('code')">@yield('code')</p>
    <h1 class="error-title">@yield('title')</h1>
    <p class="error-message">@yield('message')</p>
    <div class="error-actions">
      <a href="{{ url('/') }}" class="btn btn-primary">العودة إلى الرئيسية</a>
      @yield('extra_action')
    </div>
  </main>
</body>
</html>
