<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<style>
  body { font-family: xbriyaz, sans-serif; direction: rtl; color: #22262b; font-size: 12.5px; line-height: 1.8; }
  .banner { border: 2px solid #0b6b82; border-top: 5px solid #d9b83f; padding: 12px 16px; margin-bottom: 12px; background: #f8fbfc; }
  .banner-grid { width: 100%; border-collapse: collapse; }
  .banner-grid td { vertical-align: top; }
  .doc-title { text-align: center; font-size: 19px; font-weight: bold; color: #0b6b82; margin: 10px 0 6px; }
  .sim-badge { text-align: center; background: #fff8e1; border: 1px solid #d9b83f; color: #6e4e00; padding: 6px 10px; font-weight: bold; font-size: 11.5px; margin-bottom: 12px; }
  .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
  .meta-table th, .meta-table td { border: 1px solid #cfd8de; padding: 7px 9px; text-align: right; }
  .meta-table th { width: 34%; background: #eef6f8; color: #0b6378; font-weight: bold; }
  .ref-highlight { text-align: center; border: 2px dashed #0b6b82; background: #edf9fc; padding: 10px; margin: 12px 0; }
  .ref-highlight .lbl { font-size: 12px; color: #4f575f; font-weight: bold; }
  .ref-highlight .val { font-size: 21px; font-weight: bold; color: #0b6b82; direction: ltr; margin-top: 2px; }
  .sig-table { width: 100%; border-collapse: collapse; margin-top: 12px; }
  .sig-table td { width: 50%; text-align: center; padding: 10px; border: 1px dashed #b8c7d0; }
  .stamp-box { display: inline-block; border: 2px dashed #0b6b82; color: #0b6b82; padding: 6px 14px; font-weight: bold; margin-top: 4px; }
  .disclaimer { margin-top: 12px; padding: 8px 10px; border: 1px solid #d9b83f; background: #fffdf4; font-size: 11px; color: #5c460c; text-align: center; font-weight: bold; }
  .page-tag { text-align: left; font-size: 11px; color: #60666d; margin-bottom: 6px; }
</style>
</head>
<body>
  {{-- الصفحة الأولى: سند إثبات بلاغ فقدان البطاقة --}}
  <div class="page-tag">حافظة مستندات بدل فاقد ({{ $bundle->bundle_number }}) — صفحة 1 من 2</div>
  <div class="banner">
    <table class="banner-grid">
      <tr>
        <td style="width:55%;">
          <strong>الجمهورية اليمنية – نموذج محاكاة</strong><br>
          وزارة الداخلية – بيئة محاكاة<br>
          إدارة أمن المحافظة – نموذج تجريبي<br>
          {{ $report->police_station_name }}
        </td>
        <td style="width:45%; text-align:left;">
          <strong>رقم البلاغ:</strong> <span dir="ltr">{{ $report->report_number }}</span><br>
          <strong>تاريخ البلاغ:</strong> <span dir="ltr">{{ $report->report_date?->format('Y-m-d H:i') }}</span><br>
          <strong>الحالة:</strong> {{ $report->statusLabel() }}
        </td>
      </tr>
    </table>
  </div>

  <div class="doc-title">سند إثبات بلاغ فقدان بطاقة شخصية</div>
  <div class="sim-badge">نموذج محاكاة – غير رسمي – غير صالح للاستخدام لدى الجهات الحكومية</div>

  <table class="meta-table">
    <tr><th>الاسم الرباعي للمواطن</th><td>{{ $report->citizen_name }}</td></tr>
    <tr><th>الرقم الوطني</th><td dir="ltr">{{ $report->national_number ?: 'غير متوفر' }}</td></tr>
    <tr><th>مكان السكن</th><td>{{ $report->residence }}</td></tr>
    <tr><th>موضوع البلاغ</th><td>فقدان بطاقة شخصية</td></tr>
    <tr><th>تاريخ فقدان البطاقة</th><td dir="ltr">{{ $report->loss_date?->format('Y-m-d') }}</td></tr>
    <tr><th>مكان فقدان البطاقة</th><td>{{ $report->loss_location }}</td></tr>
    <tr><th>ظروف فقدان البطاقة</th><td>{{ $report->circumstancesLabel() }}</td></tr>
    <tr><th>اسم قسم الشرطة التجريبي</th><td>{{ $report->police_station_name }}</td></tr>
  </table>

  <table class="sig-table">
    <tr>
      <td><strong>توقيع تجريبي (محاكاة)</strong><br>ضابط المناوبة التجريبي</td>
      <td><strong>ختم تجريبي</strong><br><div class="stamp-box">ختم محاكاة تعليمي – غير رسمي</div></td>
    </tr>
  </table>

  <div class="ref-highlight">
    <div class="lbl">رقم بلاغ فقدان البطاقة</div>
    <div class="val">{{ $report->report_number }}</div>
  </div>

  <div class="disclaimer">نموذج محاكاة – غير رسمي – غير صالح للاستخدام لدى الجهات الحكومية.</div>

  <pagebreak />

  {{-- الصفحة الثانية: إفادة محاكاة نشر الإعلان --}}
  <div class="page-tag">حافظة مستندات بدل فاقد ({{ $bundle->bundle_number }}) — صفحة 2 من 2</div>
  <div class="banner" style="text-align:center;">
    <strong style="font-size:18px;color:#0b6b82;">إفادة محاكاة نشر إعلان فقدان بطاقة شخصية</strong><br>
    <span>صحيفة الثورة — بيئة محاكاة إلكترونية تعليمية</span>
  </div>
  <div class="sim-badge">نموذج محاكاة – غير رسمي – غير صالح للاستخدام لدى الجهات الحكومية</div>

  <table class="meta-table">
    <tr><th>اسم المواطن الرباعي</th><td>{{ $publication->citizen_name }}</td></tr>
    <tr><th>رقم البطاقة المفقودة</th><td dir="ltr">{{ $publication->card_number ?: 'غير متوفر' }}</td></tr>
    <tr><th>محافظة إصدار البطاقة</th><td>{{ $publication->card_issue_governorate }}</td></tr>
    <tr><th>رقم بلاغ الشرطة</th><td dir="ltr">{{ $publication->police_report_number }}</td></tr>
    <tr><th>اسم قسم الشرطة التجريبي</th><td>{{ $publication->police_station_name }}</td></tr>
    <tr><th>رقم طلب النشر</th><td dir="ltr">{{ $publication->request_number }}</td></tr>
    <tr><th>رقم قيد النشر التجريبي</th><td dir="ltr"><strong>{{ $publication->publication_register_number }}</strong></td></tr>
    <tr><th>تاريخ تقديم الطلب</th><td dir="ltr">{{ $publication->submission_date?->format('Y-m-d H:i') }}</td></tr>
    <tr><th>تاريخ النشر التجريبي</th><td dir="ltr">{{ $publication->simulated_publication_date?->format('Y-m-d') }}</td></tr>
    <tr><th>حالة الطلب</th><td>{{ $publication->statusLabel() }}</td></tr>
    <tr><th>تاريخ إنشاء الإفادة</th><td dir="ltr">{{ ($publication->updated_at ?? now())->format('Y-m-d H:i') }}</td></tr>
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
