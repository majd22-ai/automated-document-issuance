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
    <p class="notice">الأمن العام — نموذج رخصة سلاح تجريبي غير رسمي (لأغراض العرض الأكاديمي)</p>
    <h1>رخصة حمل وحيازة سلاح</h1>
    <p>ترخص الجهة المختصة بقطاع الأمن العام لحامل البيانات الموضحة أدناه وفق الضوابط والشروط المعتمدة.</p>
    <h2 class="number">{{ $number }}</h2>
    <table>
        <tr><th>اسم المرخّص له</th><td>{{ $data['full_name'] ?? $citizenName }}</td></tr>
        <tr><th>الرقم الوطني</th><td dir="ltr">{{ $data['national_id'] ?? '-' }}</td></tr>
        <tr><th>نوع السلاح</th><td>{{ $data['weapon_type'] ?? '-' }}</td></tr>
        <tr><th>العيار</th><td>{{ $data['weapon_caliber'] ?? '-' }}</td></tr>
        <tr><th>الرقم التسلسلي للسلاح</th><td dir="ltr">{{ $data['weapon_serial'] ?? '-' }}</td></tr>
        <tr><th>مبرر الترخيص</th><td>{{ $data['license_purpose'] ?? '-' }}</td></tr>
        <tr><th>محافظة الإقامة</th><td>{{ $data['residence_governorate'] ?? '-' }}</td></tr>
        <tr><th>عنوان السكن</th><td>{{ $data['residence_address'] ?? '-' }}</td></tr>
        <tr><th>تاريخ الإصدار</th><td>{{ $issuedAt->format('Y-m-d') }}</td></tr>
        <tr><th>تاريخ الانتهاء</th><td>{{ $expiresAt->format('Y-m-d') }}</td></tr>
    </table>
    <div class="verify">
        <p>امسح الرمز للتحقق من صلاحية الرخصة وسريانها داخل المنصة.</p>
        <img src="{{ $qrCode }}" alt="رمز التحقق من رخصة السلاح">
        <p>التحقق داخل المنصة الأكاديمية فقط ولا يمثل اعتمادًا حكوميًا رسميًا.</p>
    </div>
</body>
</html>
