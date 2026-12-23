<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<style>
  body { font-family: xbriyaz, sans-serif; direction: rtl; color: #1c1f24; font-size: 13px; line-height: 1.9; }
  .masthead { border-top: 4px solid #1c1f24; border-bottom: 3px double #1c1f24; padding: 12px 0; text-align: center; margin-bottom: 12px; }
  .masthead .paper-name { font-size: 28px; font-weight: bold; letter-spacing: 1px; color: #1c1f24; }
  .masthead .paper-sub { font-size: 12px; color: #555d66; margin-top: 4px; }
  .sim-bar { background: #fff8e1; border: 1px solid #d9b83f; color: #6e4e00; text-align: center; padding: 7px; font-weight: bold; font-size: 12px; margin-bottom: 16px; }
  .ad-frame { border: 2px solid #30343b; padding: 18px; background: #fcfcfd; }
  .ad-title { text-align: center; font-size: 20px; font-weight: bold; color: #0b6b82; border-bottom: 1px solid #cfd8de; padding-bottom: 8px; margin-bottom: 14px; }
  .ad-body { font-size: 14px; text-align: justify; margin-bottom: 16px; padding: 12px; background: #fff; border: 1px solid #e2e7eb; }
  .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
  .meta-table th, .meta-table td { border: 1px solid #d5dde3; padding: 7px 10px; text-align: right; }
  .meta-table th { width: 34%; background: #f3f8fa; color: #0b6378; }
  .reg-box { text-align: center; border: 2px dashed #0b6b82; background: #edf9fc; padding: 10px; margin-top: 12px; }
  .reg-box .val { font-size: 19px; font-weight: bold; color: #0b6b82; direction: ltr; }
  .disclaimer { margin-top: 16px; padding: 8px 12px; border: 1px solid #d9b83f; background: #fffdf4; font-size: 11px; color: #5c460c; text-align: center; font-weight: bold; }
</style>
</head>
<body>
  <div class="masthead">
    <div class="paper-name">صحيفة الثورة</div>
    <div class="paper-sub">صفحة إعلانات المفقودات — نموذج محاكاة صحفي تعليمي | تاريخ النشر التجريبي: <span dir="ltr">{{ $publication->simulated_publication_date?->format('Y-m-d') }}</span></div>
  </div>

  <div class="sim-bar">نموذج محاكاة – غير رسمي – غير صالح للاستخدام لدى الجهات الحكومية</div>

  <div class="ad-frame">
    <div class="ad-title">إعلان فقدان بطاقة شخصية</div>

    <div class="ad-body">
      «يعلن المواطن/ <strong>{{ $publication->citizen_name }}</strong> عن فقدان بطاقته الشخصية، الصادرة من محافظة <strong>{{ $publication->card_issue_governorate }}</strong>، وذلك بتاريخ <span dir="ltr"><strong>{{ $publication->loss_date?->format('Y-m-d') }}</strong></span> في منطقة <strong>{{ $publication->loss_location }}</strong>. وقد تم تسجيل بلاغ فقدان تجريبي برقم <span dir="ltr"><strong>{{ $publication->police_report_number }}</strong></span> ضمن نظام المحاكاة.<br><br>
      ويأتي هذا الإعلان في إطار محاكاة الإجراءات الإلكترونية الخاصة بفقدان البطاقة الشخصية».
    </div>

    <table class="meta-table">
      <tr><th>اسم المواطن</th><td>{{ $publication->citizen_name }}</td></tr>
      <tr><th>رقم البطاقة المفقودة</th><td dir="ltr">{{ $publication->card_number ?: 'غير متوفر' }}</td></tr>
      <tr><th>محافظة إصدار البطاقة</th><td>{{ $publication->card_issue_governorate }}</td></tr>
      <tr><th>تاريخ ومكان الفقدان</th><td><span dir="ltr">{{ $publication->loss_date?->format('Y-m-d') }}</span> — {{ $publication->loss_location }}</td></tr>
      <tr><th>رقم بلاغ الشرطة</th><td dir="ltr">{{ $publication->police_report_number }}</td></tr>
      <tr><th>اسم قسم الشرطة التجريبي</th><td>{{ $publication->police_station_name }}</td></tr>
      <tr><th>تاريخ النشر التجريبي</th><td dir="ltr">{{ $publication->simulated_publication_date?->format('Y-m-d') }}</td></tr>
    </table>

    <div class="reg-box">
      <div>رقم قيد النشر التجريبي</div>
      <div class="val">{{ $publication->publication_register_number }}</div>
    </div>
  </div>

  <div class="disclaimer">
    محاكاة – غير صالح للاستخدام الرسمي. هذه الصفحة نموذج محاكاة إلكتروني ولا تمثل منشورًا فعليًا صادرًا عن صحيفة الثورة.
  </div>
</body>
</html>
