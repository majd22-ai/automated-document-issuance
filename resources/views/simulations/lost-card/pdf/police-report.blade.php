<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<style>
  body { font-family: xbriyaz, sans-serif; direction: rtl; color: #22262b; font-size: 13px; line-height: 1.85; }
  .banner { border: 2px solid #0b6b82; border-top: 5px solid #d9b83f; padding: 14px 18px; margin-bottom: 16px; background: #f8fbfc; }
  .banner-grid { width: 100%; border-collapse: collapse; }
  .banner-grid td { vertical-align: top; }
  .doc-title { text-align: center; font-size: 20px; font-weight: bold; color: #0b6b82; margin: 14px 0 6px; }
  .sim-badge { text-align: center; background: #fff8e1; border: 1px solid #d9b83f; color: #6e4e00; padding: 7px 12px; font-weight: bold; font-size: 12px; margin-bottom: 16px; }
  .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
  .meta-table th, .meta-table td { border: 1px solid #cfd8de; padding: 8px 10px; text-align: right; }
  .meta-table th { width: 32%; background: #eef6f8; color: #0b6378; font-weight: bold; }
  .ref-highlight { text-align: center; border: 2px dashed #0b6b82; background: #edf9fc; padding: 10px; margin: 14px 0; }
  .ref-highlight .lbl { font-size: 12px; color: #4f575f; }
  .ref-highlight .val { font-size: 20px; font-weight: bold; color: #0b6b82; direction: ltr; }
  .sig-table { width: 100%; border-collapse: collapse; margin-top: 22px; }
  .sig-table td { width: 50%; text-align: center; padding: 12px; border: 1px dashed #b8c7d0; }
  .stamp-box { display: inline-block; border: 2px dashed #0b6b82; color: #0b6b82; padding: 8px 16px; font-weight: bold; margin-top: 6px; }
  .disclaimer { margin-top: 18px; padding: 9px 12px; border: 1px solid #d9b83f; background: #fffdf4; font-size: 11px; color: #5c460c; text-align: center; font-weight: bold; }
</style>
</head>
<body>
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
          <strong>تاريخ التقديم:</strong> <span dir="ltr">{{ $report->report_date?->format('Y-m-d H:i') }}</span><br>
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
    @if($report->additional_details)
      <tr><th>تفاصيل إضافية</th><td>{{ $report->additional_details }}</td></tr>
    @endif
    <tr><th>اسم قسم الشرطة التجريبي</th><td>{{ $report->police_station_name }}</td></tr>
    <tr><th>تاريخ تقديم البلاغ</th><td dir="ltr">{{ $report->report_date?->format('Y-m-d H:i') }}</td></tr>
    <tr><th>حالة البلاغ</th><td>{{ $report->statusLabel() }}</td></tr>
  </table>

  <div class="ref-highlight">
    <div class="lbl">رقم بلاغ فقدان البطاقة</div>
    <div class="val">{{ $report->report_number }}</div>
  </div>

  <table class="sig-table">
    <tr>
      <td>
        <strong>خانة توقيع تجريبي (بيئة محاكاة)</strong><br>
        ضابط المناوبة التجريبي — غير رسمي
      </td>
      <td>
        <strong>خانة ختم تجريبي</strong><br>
        <div class="stamp-box">ختم محاكاة تعليمي – غير رسمي</div>
      </td>
    </tr>
  </table>

  <div class="disclaimer">
    نموذج محاكاة – غير رسمي – غير صالح للاستخدام لدى الجهات الحكومية. جميع الأرقام والأختام والتوقيعات تجريبية لأغراض العرض الأكاديمي فقط.
  </div>
</body>
</html>
