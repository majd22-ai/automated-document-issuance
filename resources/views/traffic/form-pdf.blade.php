<!doctype html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><style>
@page { margin: 22px 24px; }
body { font-family: DejaVu Sans, sans-serif; direction: rtl; color: #182331; font-size: 10px; }
.wm { position: fixed; top: 44%; left: 10%; transform: rotate(-28deg); color: rgba(160,30,30,.14); font-size: 26px; font-weight: bold; }
h1 { text-align: center; font-size: 16px; margin: 0 0 6px; }
h2 { font-size: 11px; background: #e9eef4; border: 1px solid #64748b; padding: 4px 6px; margin: 10px 0 0; }
table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
th, td { border: 1px solid #687789; padding: 5px; text-align: right; }
th { background: #f1f4f8; width: 22%; }
</style></head><body>
<div class="wm">نموذج محاكاة تعليمية — غير صالح للاستخدام الرسمي</div>
<h1>استمارة طلب إصدار رخصة قيادة إلكترونية</h1>
@php $e = $app->extra_data ?? []; @endphp
<table>
  <tr><th>رقم المعاملة</th><td>{{ $app->reference }}</td><th>الحالة</th><td>{{ $app->statusLabel() }}</td></tr>
  <tr><th>فئة الرخصة</th><td>{{ $app->license_class }}</td><th>تاريخ التقديم</th><td>{{ $app->submitted_at?->format('Y-m-d') }}</td></tr>
</table>
<h2>البيانات الشخصية</h2>
<table>
  <tr><th>الاسم بالعربية</th><td>{{ $person['name_ar'] ?? '—' }}</td><th>الاسم بالإنجليزية</th><td>{{ $e['name_en'] ?? '—' }}</td></tr>
  <tr><th>الرقم الوطني</th><td>{{ $app->national_id }}</td><th>البطاقة الشخصية</th><td>{{ $person['id_card_number'] ?? '—' }}</td></tr>
  <tr><th>تاريخ الميلاد</th><td>{{ $person['birth_date'] ?? '—' }}</td><th>محل الميلاد</th><td>{{ $person['birth_place'] ?? '—' }}</td></tr>
  <tr><th>الجنس / الجنسية</th><td>{{ ($person['gender'] ?? '—').' / '.($person['nationality'] ?? '—') }}</td><th>فصيلة الدم</th><td>{{ $e['blood_type'] ?? '—' }}</td></tr>
  <tr><th>الديانة / الحالة الاجتماعية</th><td>{{ ($e['religion'] ?? '—').' / '.($e['marital_status'] ?? '—') }}</td><th>المهنة / التعليم</th><td>{{ ($e['profession'] ?? '—').' / '.($e['education_level'] ?? '—') }}</td></tr>
  <tr><th>العنوان</th><td>{{ trim(($e['city'] ?? '').' '.($e['street'] ?? '')) ?: '—' }}</td><th>الهاتف</th><td>{{ $person['phone'] ?? '—' }}</td></tr>
</table>
<h2>نتائج الفحوصات والاختبارات المعتمدة</h2>
<table>
  @foreach(['medical' => 'الفحص الطبي', 'theory' => 'الاختبار النظري', 'practical' => 'الاختبار العملي'] as $t => $lbl)
    @php $cd = $states[$t]['code']; $ex = $states[$t]['exam']; @endphp
    <tr>
      <th>{{ $lbl }}</th>
      <td colspan="3">
        @if($cd && $ex)
          الجهة: {{ $cd->institution->name ?? '—' }} | المعتمد: {{ $ex->examiner_name }} | التاريخ: {{ $ex->examDate()?->format('Y-m-d') }}
          @if($t === 'medical') | النتيجة: لائق طبيًا (النظر: {{ $ex->vision }}) @endif
          @if($t === 'theory') | الدرجة: {{ $ex->total_score }}/100 @endif
          @if($t === 'practical') | الفئة: {{ $ex->license_class }} | الدرجة: {{ $ex->total_score }}% @endif
        @else — @endif
      </td>
    </tr>
  @endforeach
</table>
@if($license)
<h2>بيانات الرخصة الصادرة</h2>
<table>
  <tr><th>رقم الرخصة</th><td>{{ $license->license_number }}</td><th>الفئة</th><td>{{ $license->license_class }}</td></tr>
  <tr><th>تاريخ الإصدار</th><td>{{ $license->issued_at->format('Y-m-d') }}</td><th>تاريخ الانتهاء</th><td>{{ $license->expires_at->format('Y-m-d') }}</td></tr>
</table>
@endif
</body></html>
