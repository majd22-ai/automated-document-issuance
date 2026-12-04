<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 24mm 20mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #172b3a; line-height: 1.8; }
        .notice { border: 2px solid #1a4b6e; color: #1a4b6e; padding: 10px; text-align: center; font-weight: bold; }
        h1, h2, p { text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #789; padding: 9px; text-align: right; }
        th { width: 34%; background: #edf3f6; }
        .verify { text-align: center; margin-top: 24px; }
        .verify img { width: 120px; height: 120px; }
        .number { direction: ltr; text-align: center; }
    </style>
</head>
<body>
    <p class="notice">الأمن العام — محضر بلاغ فقدان أو تلف رخصة سلاح هوائي (نموذج تجريبي غير رسمي)</p>
    <h1>بلاغ فقدان أو تلف رخصة سلاح هوائي</h1>
    <p>توثق الجهة المختصة بقطاع الأمن العام قيد البلاغ المقدم من المواطن الموضحة بياناته أدناه.</p>
    <h2 class="number">{{ $number }}</h2>
    <table>
        <tr><th>اسم مقدم البلاغ</th><td>{{ $data['full_name'] ?? $citizenName }}</td></tr>
        <tr><th>الرقم الوطني</th><td dir="ltr">{{ $data['national_id'] ?? '-' }}</td></tr>
        <tr><th>نوع البلاغ</th><td>{{ $data['report_type'] ?? '-' }}</td></tr>
        <tr><th>رقم الرخصة السابقة</th><td dir="ltr">{{ $data['previous_license_number'] ?? '-' }}</td></tr>
        <tr><th>نوع السلاح الهوائي وعياره</th><td>{{ $data['airgun_type'] ?? '-' }}</td></tr>
        <tr><th>تاريخ الواقعة</th><td>{{ $data['incident_date'] ?? '-' }}</td></tr>
        <tr><th>مكان الفقدان / سبب التلف</th><td>{{ $data['incident_location'] ?? '-' }}</td></tr>
        <tr><th>تفاصيل البلاغ</th><td>{{ $data['incident_details'] ?? '-' }}</td></tr>
        <tr><th>تاريخ قيد البلاغ</th><td>{{ $issuedAt->format('Y-m-d') }}</td></tr>
        <tr><th>صلاحية المحضر</th><td>{{ $expiresAt->format('Y-m-d') }}</td></tr>
    </table>
    <div class="verify">
        <p>امسح الرمز للتحقق من قيد البلاغ وسريانه داخل المنصة.</p>
        <img src="{{ $qrCode }}" alt="رمز التحقق من محضر البلاغ">
        <p>التحقق داخل المنصة الأكاديمية فقط ولا يمثل اعتمادًا حكوميًا رسميًا.</p>
    </div>
</body>
</html>
