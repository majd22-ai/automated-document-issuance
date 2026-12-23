<!doctype html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><style>
@page { margin: 28px; }
body { font-family: DejaVu Sans, sans-serif; direction: rtl; color: #182331; font-size: 12px; }
.watermark { position: fixed; top: 40%; left: 10%; color: rgba(170,30,30,.14); font-size: 28px; font-weight: bold; transform: rotate(-25deg); }
.head { border: 2px solid #27364b; padding: 14px; text-align: center; }
h1 { margin: 4px; font-size: 19px; } h2 { font-size: 14px; background: #e9eef4; padding: 7px; margin-top: 20px; }
table { width: 100%; border-collapse: collapse; margin-top: 12px; } th, td { border: 1px solid #687789; padding: 8px; text-align: right; } th { width: 28%; background: #f1f4f8; }
.qr { width: 105px; height: 105px; }
.notice { border: 1px solid #a22; color: #912; padding: 10px; text-align: center; font-weight: bold; margin-top: 20px; }
</style></head><body>
<div class="watermark">إيصال سداد تجريبي — محاكاة مرورية</div>
<div class="head"><div>الإدارة العامة للمرور — النظام المروري التجريبي</div><h1>إيصال سداد مخالفة مرورية</h1><div>بيئة محاكاة تجريبية</div></div>
<h2>بيانات المخالفة والسداد</h2><table>
<tr><th>مرجع الإيصال</th><td>{{ $violation->receipt_reference }}</td><th>رقم المخالفة</th><td>{{ $violation->violation_number }}</td></tr>
<tr><th>صاحب الحساب</th><td>{{ $violation->citizen?->name }}</td><th>الوصف</th><td>{{ $violation->description }}</td></tr>
<tr><th>المبلغ المسدد</th><td>{{ $violation->amount }} {{ $violation->currency }}</td><th>وسيلة السداد</th><td>{{ $violation->wallet_type === 'jawali' ? 'محفظة جوالي (تجريبي)' : 'محفظة جيب (تجريبي)' }}</td></tr>
<tr><th>تاريخ المخالفة</th><td>{{ $violation->violation_date?->format('Y-m-d') ?? '—' }}</td><th>تاريخ السداد</th><td>{{ $violation->paid_at?->format('Y-m-d H:i') ?? '—' }}</td></tr>
</table>
<h2>رمز التحقق (QR)</h2>
<div><img class="qr" src="{{ $qrCode }}" alt="QR"></div>
<div class="notice">إيصال سداد تجريبي — لا يمثل تحصيلًا ماليًا حقيقيًا</div>
</body></html>
