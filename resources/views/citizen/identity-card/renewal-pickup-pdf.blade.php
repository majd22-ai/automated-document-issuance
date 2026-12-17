<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: xbriyaz, dejavusans, sans-serif;
            direction: rtl;
            text-align: right;
            color: #182331;
            font-size: 12pt;
            line-height: 1.7;
            margin: 0;
            padding: 0;
        }
        .header {
            text-align: center;
            border-bottom: 1.5px solid #687789;
            padding: 8px 0 14px 0;
            margin-bottom: 18px;
        }
        .header h1 {
            margin: 8px 0 4px 0;
            font-size: 18pt;
            color: #0f2942;
        }
        .header p {
            margin: 0;
            font-size: 10.5pt;
            color: #475569;
        }
        table.details {
            width: 100%;
            border-collapse: collapse;
            margin: 16px 0;
        }
        table.details th,
        table.details td {
            border: 1px solid #687789;
            padding: 9px 12px;
            text-align: right;
            vertical-align: middle;
        }
        table.details th {
            width: 34%;
            background-color: #f1f4f8;
            font-weight: bold;
            color: #182331;
        }
        .ltr {
            direction: ltr;
            unicode-bidi: embed;
            text-align: left;
            font-family: dejavusans, xbriyaz, sans-serif;
        }
        .steps-box {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            padding: 12px 16px;
            margin: 16px 0;
        }
        .steps-box h2 {
            margin: 0 0 6px 0;
            font-size: 12pt;
            color: #0f2942;
        }
        .steps-box ol {
            margin: 0;
            padding-right: 18px;
        }
    </style>
</head>
<body>
    <div class="header">
        <img src="{{ $logo }}" width="86" alt="شعار منصة الإصدار الآلي">
        <h1>نموذج موعد استلام البطاقة المجددة</h1>
        <p>منصة الإصدار الآلي للوثائق الرسمية · محاكاة أكاديمية</p>
    </div>
    @php($localStart = $visit->starts_at->setTimezone(config('operations.timezone')))
    <table class="details">
        <tr><th>رقم الطلب</th><td class="ltr">{{ $application->reference }}</td></tr>
        <tr><th>اسم المواطن</th><td>{{ data_get($form->data, 'applicant_name') ?: $application->citizen->name }}</td></tr>
        <tr><th>الرقم الوطني</th><td class="ltr">{{ data_get($form->data, 'national_id') ?: $application->citizen->nationalIdentity() }}</td></tr>
        <tr><th>الخدمة</th><td>{{ $application->service_snapshot['name'] ?? $application->service?->name }}</td></tr>
        <tr><th>تاريخ الاستلام</th><td class="ltr">{{ $localStart->format('Y-m-d') }}</td></tr>
        <tr><th>وقت الاستلام</th><td class="ltr">{{ $localStart->format('H:i') }}</td></tr>
        <tr><th>مركز الاستلام والموقع المسجل</th><td>{{ $visit->center }}</td></tr>
    </table>
    <div class="steps-box">
        <h2>خطوات وتعليمات استلام الوثيقة:</h2>
        <ol>
            <li>تابع إشعار جاهزية البطاقة في حسابك قبل التوجه إلى المركز.</li>
            <li>احضر شخصيًا في الموعد المحدد أعلاه إلى مركز الاستلام المذكور.</li>
            <li>أحضر البطاقة الشخصية السابقة ومرجع الطلب وهذا النموذج الإلكتروني عند الاستلام.</li>
        </ol>
    </div>
</body>
</html>
