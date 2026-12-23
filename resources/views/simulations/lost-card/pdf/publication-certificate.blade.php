<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<style>
  body { font-family: xbriyaz, sans-serif; direction: rtl; color: #22262b; font-size: 13px; line-height: 1.85; }
  .header { border: 2px solid #0b6b82; border-top: 5px solid #d9b83f; padding: 14px 18px; background: #f8fbfc; margin-bottom: 16px; text-align: center; }
  .header h1 { margin: 0 0 4px; font-size: 20px; color: #0b6b82; }
  .header p { margin: 0; font-size: 12px; color: #555d66; }
  .sim-badge { text-align: center; background: #fff8e1; border: 1px solid #d9b83f; color: #6e4e00; padding: 7px 12px; font-weight: bold; font-size: 12px; margin-bottom: 16px; }
  .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
  .meta-table th, .meta-table td { border: 1px solid #cfd8de; padding: 8px 10px; text-align: right; }
  .meta-table th { width: 35%; background: #eef6f8; color: #0b6378; font-weight: bold; }
  .ref-highlight { text-align: center; border: 2px dashed #0b6b82; background: #edf9fc; padding: 10px; margin: 14px 0; }
  .ref-highlight .lbl { font-size: 12px; color: #4f575f; }
  .ref-highlight .val { font-size: 20px; font-weight: bold; color: #0b6b82; direction: ltr; }
  .disclaimer { margin-top: 16px; padding: 10px 14px; border: 1px solid #d9b83f; background: #fffdf4; font-size: 11.5px; color: #5c460c; text-align: center; font-weight: bold; }
</style>
</head>
<body>
  <div class="header">
    <h1>إفادة محاكاة نشر إعلان فقدان بطاقة شخصية</h1>
    <p>نظام محاكاة إجراءات فقدان البطاقة الشخصية — صحيفة الثورة (بيئة محاكاة تعليمية)</p>
  </div>

  <div class="sim-badge">نموذج محاكاة – غير رسمي – غير صالح للاستخدام لدى الجهات الحكومية</div>

  <table class="meta-table">
    <tr><th>1. اسم المواطن الرباعي</th><td>{{ $publication->citizen_name }}</td></tr>
    <tr><th>2. رقم البطاقة المفقودة</th><td dir="ltr">{{ $publication->card_number ?: 'غير متوفر' }}</td></tr>
    <tr><th>3. محافظة إصدار البطاقة</th><td>{{ $publication->card_issue_governorate }}</td></tr>
    <tr><th>4. رقم بلاغ الشرطة</th><td dir="ltr">{{ $publication->police_report_number }}</td></tr>
    <tr><th>5. اسم قسم الشرطة التجريبي</th><td>{{ $publication->police_station_name }}</td></tr>
    <tr><th>6. رقم طلب النشر</th><td dir="ltr">{{ $publication->request_number }}</td></tr>
    <tr><th>7. رقم قيد النشر التجريبي</th><td dir="ltr"><strong>{{ $publication->publication_register_number }}</strong></td></tr>
    <tr><th>8. تاريخ تقديم الطلب</th><td dir="ltr">{{ $publication->submission_date?->format('Y-m-d H:i') }}</td></tr>
    <tr><th>9. تاريخ النشر التجريبي</th><td dir="ltr">{{ $publication->simulated_publication_date?->format('Y-m-d') }}</td></tr>
    <tr><th>10. حالة الطلب</th><td>{{ $publication->statusLabel() }}</td></tr>
    <tr><th>11. تاريخ إنشاء الإفادة</th><td dir="ltr">{{ ($publication->updated_at ?? now())->format('Y-m-d H:i') }}</td></tr>
  </table>

  <div class="ref-highlight">
    <div class="lbl">رقم قيد نشر الإعلان</div>
    <div class="val">{{ $publication->publication_register_number }}</div>
  </div>

  <div class="disclaimer">
    هذه الإفادة صادرة عن نظام محاكاة إلكتروني، ولا تمثل شهادة نشر رسمية صادرة عن صحيفة الثورة، ولا تصلح للاستخدام لدى الجهات الحكومية.
  </div>
</body>
</html>
