@extends('layouts.public')
@section('title', 'التحقق من إيصال الدفع الإلكتروني التجريبي - منصة الإصدار الآلي')
@section('content')
<section class="section">
    <div class="container" style="max-width:760px;">
        <div class="ops-page-head">
            <h1>التحقق من إيصال الدفع الإلكتروني التجريبي</h1>
            <p class="ops-help">نتيجة التحقق المباشر من صحة إيصال الدفع عبر رمز QR في بيئة المحاكاة.</p>
        </div>

        <div class="card" style="padding:1.75rem;margin-top:1.25rem;">
            @if(! $found)
                <div style="background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;padding:1rem;border-radius:8px;margin-bottom:1rem;font-weight:700;">
                    لم يتم العثور على إيصال دفع مطابق لهذا الرمز.
                </div>
                <p style="color:#475569;margin:0;">تأكد من مسح رمز QR الصحيح أو مراجعة الرقم المرجعي للعملية.</p>
            @elseif($refunded)
                <div style="background:#fef3c7;border:1px solid #fcd34d;color:#92400e;padding:1rem;border-radius:8px;margin-bottom:1.25rem;font-weight:700;">
                    إيصال دفع مسترد — تم استرداد مبلغ هذه العملية ولم يعد السداد ساريًا.
                </div>
            @elseif($valid)
                <div style="background:#dcfce7;border:1px solid #86efac;color:#166534;padding:1rem;border-radius:8px;margin-bottom:1.25rem;font-weight:700;">
                    إيصال دفع إلكتروني تجريبي صالح ومؤكد في المنصة.
                </div>
            @else
                <div style="background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;padding:1rem;border-radius:8px;margin-bottom:1.25rem;font-weight:700;">
                    حالة الإيصال غير صالحة للسداد ({{ $payment->statusLabel() }}).
                </div>
            @endif

            @if($found)
                <table class="table" style="width:100%;border-collapse:collapse;font-size:.92rem;">
                    <tbody>
                        <tr style="border-bottom:1px solid #e2e8f0;">
                            <th style="padding:.7rem;text-align:right;width:35%;color:#475569;">الرقم المرجعي الفريد</th>
                            <td style="padding:.7rem;font-family:monospace;font-weight:700;"><bdi>{{ $payment->transaction_reference }}</bdi></td>
                        </tr>
                        <tr style="border-bottom:1px solid #e2e8f0;">
                            <th style="padding:.7rem;text-align:right;color:#475569;">رقم الطلب</th>
                            <td style="padding:.7rem;font-family:monospace;"><bdi>{{ $payment->application?->reference ?? '—' }}</bdi></td>
                        </tr>
                        <tr style="border-bottom:1px solid #e2e8f0;">
                            <th style="padding:.7rem;text-align:right;color:#475569;">الخدمة</th>
                            <td style="padding:.7rem;">{{ $payment->application?->service?->name ?? $payment->application?->service_name ?? '—' }}</td>
                        </tr>
                        <tr style="border-bottom:1px solid #e2e8f0;">
                            <th style="padding:.7rem;text-align:right;color:#475569;">وسيلة الدفع</th>
                            <td style="padding:.7rem;">{{ $payment->walletLabel() }} (محاكاة تجريبية)</td>
                        </tr>
                        <tr style="border-bottom:1px solid #e2e8f0;">
                            <th style="padding:.7rem;text-align:right;color:#475569;">المبلغ والعملة</th>
                            <td style="padding:.7rem;font-weight:700;">{{ $payment->amount }} {{ $payment->currency }}</td>
                        </tr>
                        <tr style="border-bottom:1px solid #e2e8f0;">
                            <th style="padding:.7rem;text-align:right;color:#475569;">الحالة</th>
                            <td style="padding:.7rem;font-weight:700;">{{ $payment->statusLabel() }}</td>
                        </tr>
                        <tr style="border-bottom:1px solid #e2e8f0;">
                            <th style="padding:.7rem;text-align:right;color:#475569;">تاريخ السداد</th>
                            <td style="padding:.7rem;" dir="ltr">{{ $payment->paid_at?->format('Y-m-d H:i') ?? '—' }}</td>
                        </tr>
                        @if($refunded)
                            <tr style="border-bottom:1px solid #e2e8f0;">
                                <th style="padding:.7rem;text-align:right;color:#475569;">مرجع الاسترداد</th>
                                <td style="padding:.7rem;font-family:monospace;"><bdi>{{ $payment->refund_reference }}</bdi></td>
                            </tr>
                            <tr style="border-bottom:1px solid #e2e8f0;">
                                <th style="padding:.7rem;text-align:right;color:#475569;">تاريخ الاسترداد</th>
                                <td style="padding:.7rem;" dir="ltr">{{ $payment->refunded_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            @endif

            <div style="margin-top:1.25rem;padding:.75rem 1rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;font-size:.82rem;color:#64748b;">
                تاريخ الفحص: <bdi dir="ltr">{{ $checkedAt }}</bdi> — هذا الإيصال صادر عن منظومة الدفع الإلكتروني التجريبي ولا يمثل تحصيلًا ماليًا حقيقيًا.
            </div>
        </div>
    </div>
</section>
@endsection
