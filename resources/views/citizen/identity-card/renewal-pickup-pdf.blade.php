<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; direction: rtl; text-align: right; color: #182331; }
        header { text-align: center; border-bottom: 1px solid #687789; padding: 12px; }
        table { width: 100%; border-collapse: collapse; margin-block: 20px; }
        th, td { border: 1px solid #687789; padding: 9px; text-align: right; }
        th { width: 33%; background: #f1f4f8; }
    </style>
</head>
<body>
    <header>
        <img src="{{ $logo }}" width="90" alt="شعار منصة الإصدار الآلي">
        <h1>نموذج موعد استلام البطاقة المجددة</h1>
        <p>منصة الإصدار الآلي للوثائق الرسمية · محاكاة أكاديمية</p>
    </header>
    @php($localStart = $visit->starts_at->setTimezone(config('operations.timezone')))
    <table>
        <tr><th>رقم الطلب</th><td dir="ltr">{{ $application->reference }}</td></tr>
        <tr><th>اسم المواطن</th><td>{{ data_get($form->data, 'applicant_name') ?: $application->citizen->name }}</td></tr>
        <tr><th>الرقم الوطني</th><td dir="ltr">{{ data_get($form->data, 'national_id') ?: $application->citizen->nationalIdentity() }}</td></tr>
        <tr><th>الخدمة</th><td>{{ $application->service_snapshot['name'] ?? $application->service?->name }}</td></tr>
        <tr><th>تاريخ الاستلام</th><td dir="ltr">{{ $localStart->format('Y-m-d') }}</td></tr>
        <tr><th>وقت الاستلام</th><td dir="ltr">{{ $localStart->format('H:i') }}</td></tr>
        <tr><th>مركز الاستلام والموقع المسجل</th><td>{{ $visit->center }}</td></tr>
    </table>
    <p>تابع إشعار جاهزية البطاقة. أحضر البطاقة السابقة ومرجع الطلب عند الاستلام.</p>
    <img src="{{ $qrCode }}" width="126" height="126" alt="رمز التحقق من النموذج">
    <p>يفتح الرمز النسخة المسجلة في حساب المواطن.</p>
</body>
</html>
