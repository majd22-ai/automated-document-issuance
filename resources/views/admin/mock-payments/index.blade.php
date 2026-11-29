@extends('layouts.public')
@section('title', 'إدارة عمليات الدفع التجريبية - منصة الإصدار الآلي')
@section('content')
<section class="section">
    <div class="container">
        <div class="ops-page-head">
            <h1>إدارة عمليات الدفع الإلكتروني التجريبية</h1>
            <p class="ops-help">متابعة وتدقيق سجلات عمليات الدفع عبر محفظتي جيب وجوالي وبوابة MockGateway.</p>
        </div>

        {{-- إحصائيات سريعة --}}
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;margin-block:1.25rem">
            <div class="card" style="padding:1.25rem;text-align:center">
                <span style="color:#64748b;font-size:.9rem">إجمالي العمليات</span>
                <p style="font-size:1.6rem;font-weight:700;margin:.4rem 0 0">{{ $stats['total'] }}</p>
            </div>
            <div class="card" style="padding:1.25rem;text-align:center;border-top:3px solid #16a34a">
                <span style="color:#16a34a;font-size:.9rem">العمليات الناجحة</span>
                <p style="font-size:1.6rem;font-weight:700;margin:.4rem 0 0;color:#16a34a">{{ $stats['success'] }}</p>
            </div>
            <div class="card" style="padding:1.25rem;text-align:center;border-top:3px solid #dc2626">
                <span style="color:#dc2626;font-size:.9rem">العمليات الفاشلة</span>
                <p style="font-size:1.6rem;font-weight:700;margin:.4rem 0 0;color:#dc2626">{{ $stats['failed'] }}</p>
            </div>
            <div class="card" style="padding:1.25rem;text-align:center;border-top:3px solid #ca8a04">
                <span style="color:#ca8a04;font-size:.9rem">قيد المعالجة / أخرى</span>
                <p style="font-size:1.6rem;font-weight:700;margin:.4rem 0 0;color:#ca8a04">{{ $stats['pending'] }}</p>
            </div>
            <div class="card" style="padding:1.25rem;text-align:center;border-top:3px solid #0284c7">
                <span style="color:#0284c7;font-size:.9rem">إجمالي المبالغ المحصلة</span>
                <p style="font-size:1.4rem;font-weight:700;margin:.4rem 0 0;color:#0284c7">{{ number_format($stats['total_amount'], 2) }} ريال</p>
            </div>
        </div>

        {{-- أدوات البحث والتصفية --}}
        <form method="GET" class="card" style="padding:1.25rem;margin-bottom:1.5rem">
            <div style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end">
                <div style="flex:1;min-width:220px">
                    <label style="display:block;margin-bottom:.3rem;font-size:.85rem;font-weight:600">بحث (رقم العملية، رقم الطلب، الهاتف)</label>
                    <input type="search" name="search" class="form-control" value="{{ request('search') }}" placeholder="ابحث برقم المعاملة أو الطلب...">
                </div>
                <div style="min-width:160px">
                    <label style="display:block;margin-bottom:.3rem;font-size:.85rem;font-weight:600">المحفظة</label>
                    <select name="wallet" class="form-control">
                        <option value="">كل المحافظ</option>
                        <option value="jaib" @selected(request('wallet')==='jaib')>محفظة جيب (Jaib)</option>
                        <option value="jawali" @selected(request('wallet')==='jawali')>محفظة جوالي (Jawali)</option>
                    </select>
                </div>
                <div style="min-width:160px">
                    <label style="display:block;margin-bottom:.3rem;font-size:.85rem;font-weight:600">الحالة</label>
                    <select name="status" class="form-control">
                        <option value="">كل الحالات</option>
                        <option value="SUCCESS" @selected(request('status')==='SUCCESS')>ناجحة</option>
                        <option value="FAILED" @selected(request('status')==='FAILED')>فاشلة</option>
                        <option value="PENDING" @selected(request('status')==='PENDING')>قيد المعالجة</option>
                        <option value="EXPIRED" @selected(request('status')==='EXPIRED')>منتهية</option>
                        <option value="ALREADY_USED" @selected(request('status')==='ALREADY_USED')>مستخدمة مسبقاً</option>
                    </select>
                </div>
                <div>
                    <button type="submit" class="btn btn-primary">تصفية</button>
                    @if(request()->anyFilled(['search','wallet','status']))
                        <a href="{{ route('admin.mock-payments.index') }}" class="btn btn-outline">إعادة ضبط</a>
                    @endif
                </div>
            </div>
        </form>

        {{-- جدول العمليات --}}
        <div class="card" style="padding:1rem;overflow-x:auto">
            <table class="table" style="width:100%;font-size:.9rem;border-collapse:collapse">
                <thead>
                    <tr style="border-bottom:2px solid #e2e8f0;text-align:right">
                        <th style="padding:.75rem">رقم العملية (المرجع)</th>
                        <th style="padding:.75rem">رقم الطلب</th>
                        <th style="padding:.75rem">المواطن</th>
                        <th style="padding:.75rem">المحفظة</th>
                        <th style="padding:.75rem">المبلغ</th>
                        <th style="padding:.75rem">كود الدفع</th>
                        <th style="padding:.75rem">الهاتف</th>
                        <th style="padding:.75rem">الحالة</th>
                        <th style="padding:.75rem">التاريخ والوقت</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        <tr style="border-bottom:1px solid #f1f5f9">
                            <td style="padding:.75rem;font-family:monospace;font-weight:600"><bdi>{{ $payment->transaction_reference }}</bdi></td>
                            <td style="padding:.75rem;font-family:monospace"><bdi>{{ $payment->application?->reference ?? '—' }}</bdi></td>
                            <td style="padding:.75rem">{{ $payment->application?->citizen?->name ?? $payment->user?->name ?? '—' }}</td>
                            <td style="padding:.75rem">
                                <span style="display:inline-block;padding:.2rem .5rem;border-radius:4px;font-size:.8rem;font-weight:600;background:{{ $payment->wallet_type==='jaib'?'#ea580c':'#0d9488' }};color:#fff">
                                    {{ $payment->wallet_type === 'jaib' ? 'جيب' : 'جوالي' }}
                                </span>
                            </td>
                            <td style="padding:.75rem;font-weight:600">{{ $payment->amount }} {{ $payment->currency }}</td>
                            <td style="padding:.75rem;font-family:monospace;letter-spacing:1px">{{ $payment->payment_code }}</td>
                            <td style="padding:.75rem;font-family:monospace"><bdi>{{ $payment->phone_number }}</bdi></td>
                            <td style="padding:.75rem">
                                @php
                                    $badgeBg = match($payment->status) {
                                        'SUCCESS' => '#dcfce7;color:#166534;border:1px solid #86efac',
                                        'FAILED' => '#fee2e2;color:#991b1b;border:1px solid #fca5a5',
                                        'PENDING' => '#fef9c3;color:#854d0e;border:1px solid #fde047',
                                        default => '#f1f5f9;color:#475569;border:1px solid #cbd5e1'
                                    };
                                @endphp
                                <span style="display:inline-block;padding:.2rem .55rem;border-radius:4px;font-size:.78rem;font-weight:700;background:{{ $badgeBg }}">
                                    {{ $payment->statusLabel() }}
                                </span>
                                @if($payment->failure_reason)
                                    <small style="display:block;color:#dc2626;font-size:.75rem;margin-top:.2rem">{{ $payment->failure_reason }}</small>
                                @endif
                            </td>
                            <td style="padding:.75rem;font-size:.8rem;color:#64748b" dir="ltr">{{ $payment->created_at->format('Y-m-d H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align:center;padding:2rem;color:#64748b">لا توجد عمليات دفع مسجلة مطابقة للبحث.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div style="margin-top:1.25rem">
                {{ $payments->links() }}
            </div>
        </div>
    </div>
</section>
@endsection
