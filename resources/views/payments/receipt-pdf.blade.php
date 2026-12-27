<!doctype html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><style>
@page { margin: 28px; }
body { font-family: DejaVu Sans, sans-serif; direction: rtl; color: #182331; font-size: 12px; }
.watermark { position: fixed; top: 40%; left: 10%; color: rgba(170,30,30,.14); font-size: 30px; font-weight: bold; transform: rotate(-25deg); }
.head { border: 2px solid #27364b; padding: 14px; text-align: center; }
h1 { margin: 4px; font-size: 20px; } h2 { font-size: 14px; background: #e9eef4; padding: 7px; margin-top: 22px; }
table { width: 100%; border-collapse: collapse; margin-top: 12px; } th, td { border: 1px solid #687789; padding: 9px; text-align: right; } th { width: 28%; background: #f1f4f8; }
.qr-wrap { display: table; width: 100%; margin-top: 10px; }
.qr-cell { display: table-cell; vertical-align: middle; }
.qr { width: 110px; height: 110px; }
.verify-url { font-size: 9px; color: #334155; word-break: break-all; direction: ltr; text-align: left; margin-top: 4px; }
.notice { border: 1px solid #a22; color: #912; padding: 10px; text-align: center; font-weight: bold; margin-top: 22px; }
.footer { margin-top: 22px; text-align: center; color: #556; font-size: 9px; }
</style></head><body>
<div class="watermark">سند تجريبي — لا يمثل تحصيلًا ماليًا حقيقيًا</div>
<div class="head"><div>منصة الإصدار الآلي للوثائق — نظام الدفع التجريبي</div><h1>إيصال دفع إلكتروني تجريبي</h1><div>غير صالح لإثبات دفع حكومي حقيقي</div></div>
<h2>بيانات العملية</h2><table>
<tr><th>رقم السند / المرجع الفريد</th><td>{{ $reference }}</td><th>رقم الطلب</th><td>{{ $application->reference }}</td></tr>
<tr><th>الخدمة</th><td>{{ $application->service?->name ?? $application->service_name }}</td><th>حالة الطلب</th><td>{{ $application->statusLabel() }}</td></tr>
<tr><th>صاحب الطلب</th><td>{{ $application->citizen->name }}</td><th>الرقم الوطني</th><td>{{ $application->citizen->nationalIdentity() ?? '—' }}</td></tr>
<tr><th>المبلغ</th><td>{{ $charge->amount }} {{ $charge->currency }}</td><th>وسيلة الدفع</th><td>{{ $method }}</td></tr>
<tr><th>تاريخ السداد المسجل</th><td>{{ $paidAt?->format('Y-m-d H:i') ?? '—' }}</td><th>حالة الفاتورة</th><td>{{ $charge->statusLabel() }}</td></tr>
@if(!empty($accountNumber))
<tr><th>رقم المحفظة التجريبية</th><td colspan="3">{{ $accountNumber }}</td></tr>
@endif
</table>
<h2>رمز التحقق الإلكتروني (QR)</h2>
<div class="qr-wrap">
    <div class="qr-cell" style="width:125px;"><img class="qr" src="{{ $qrCode }}" alt="رمز التحقق QR"></div>
    <div class="qr-cell">
        <div>امسح الرمز للتحقق من صحة هذا الإيصال وحالته في منصة الإصدار الآلي (بيئة المحاكاة):</div>
        @if(!empty($verifyUrl))
            <div class="verify-url">{{ $verifyUrl }}</div>
        @endif
    </div>
</div>
<div class="notice">إيصال دفع تجريبي — محاكاة — لا يمثل إثبات تحصيل مالي حقيقي</div>
<div class="footer">تم إنشاء هذه النسخة في {{ now()->format('Y-m-d H:i') }}. لا تمثل العملية تحويلًا أو تحصيلًا ماليًا حقيقيًا.</div>
</body></html>
