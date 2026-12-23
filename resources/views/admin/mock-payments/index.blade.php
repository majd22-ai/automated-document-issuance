@extends('layouts.public')
@section('title', 'إدارة المدفوعات والتقارير المالية - منصة الإصدار الآلي')
@section('content')
<section class="section">
    <div class="container">
        <div class="ops-page-head" style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem;">
            <div>
                <h1>إدارة المدفوعات الإلكترونية والتقارير المالية</h1>
                <p class="ops-help">متابعة وتدقيق عمليات الدفع الإلكتروني التجريبي (جيب وجوالي)، إدارة الأرصدة، تنفيذ الاسترداد، ومقارنة القنوات المالية.</p>
            </div>
            <div>
                <a href="{{ route('admin.mock-payments.export', request()->query()) }}" class="btn btn-primary">
                    تصدير التقرير المالي (CSV)
                </a>
            </div>
        </div>

        @include('operations.messages')

        {{-- مؤشرات مالية شاملة --}}
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(185px,1fr));gap:.9rem;margin-block:1.25rem;">
            <div class="card" style="padding:1.1rem;text-align:center;">
                <span style="color:#64748b;font-size:.84rem;">إجمالي العمليات الإلكترونية</span>
                <p style="font-size:1.5rem;font-weight:700;margin:.35rem 0 0;">{{ $stats['total'] }}</p>
            </div>
            <div class="card" style="padding:1.1rem;text-align:center;border-top:3px solid #16a34a;">
                <span style="color:#16a34a;font-size:.84rem;">العمليات الناجحة</span>
                <p style="font-size:1.5rem;font-weight:700;margin:.35rem 0 0;color:#16a34a;">{{ $stats['success'] }}</p>
            </div>
            <div class="card" style="padding:1.1rem;text-align:center;border-top:3px solid #dc2626;">
                <span style="color:#dc2626;font-size:.84rem;">الفاشلة / الملغاة</span>
                <p style="font-size:1.5rem;font-weight:700;margin:.35rem 0 0;color:#dc2626;">{{ $stats['failed'] }} / {{ $stats['cancelled'] ?? 0 }}</p>
            </div>
            <div class="card" style="padding:1.1rem;text-align:center;border-top:3px solid #d97706;">
                <span style="color:#d97706;font-size:.84rem;">المستردة ({{ $stats['refunded'] ?? 0 }})</span>
                <p style="font-size:1.25rem;font-weight:700;margin:.35rem 0 0;color:#d97706;">{{ number_format($stats['refunded_amount'] ?? 0, 2) }} ريال</p>
            </div>
            <div class="card" style="padding:1.1rem;text-align:center;border-top:3px solid #0284c7;">
                <span style="color:#0284c7;font-size:.84rem;">صافي المحصّل إلكترونيًا</span>
                <p style="font-size:1.25rem;font-weight:700;margin:.35rem 0 0;color:#0284c7;">{{ number_format($stats['total_amount'], 2) }} ريال</p>
                <small style="color:#64748b;">جيب: {{ number_format($stats['jaib_amount'] ?? 0, 0) }} | جوالي: {{ number_format($stats['jawali_amount'] ?? 0, 0) }}</small>
            </div>
            <div class="card" style="padding:1.1rem;text-align:center;border-top:3px solid #475569;">
                <span style="color:#475569;font-size:.84rem;">السداد اليدوي والبريدي</span>
                <p style="font-size:1.15rem;font-weight:700;margin:.35rem 0 0;color:#334155;">{{ number_format(($stats['manual_amount'] ?? 0) + ($stats['postal_amount'] ?? 0), 2) }} ريال</p>
                <small style="color:#64748b;">يدوي: {{ $stats['manual_count'] ?? 0 }} | بريدي: {{ $stats['postal_count'] ?? 0 }}</small>
            </div>
        </div>

        {{-- توزيع الإيرادات حسب الخدمة --}}
        @if(isset($serviceBreakdown) && $serviceBreakdown->isNotEmpty())
            <div class="card" style="padding:1.1rem 1.25rem;margin-bottom:1.25rem;">
                <h2 style="font-size:1.05rem;margin:0 0 .75rem 0;">التقرير المالي حسب الخدمة (المدفوعات الإلكترونية الناجحة)</h2>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:.75rem;">
                    @foreach($serviceBreakdown as $row)
                        <div style="padding:.75rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">
                            <div style="font-weight:600;font-size:.88rem;color:#1e293b;">{{ $row->service_name }}</div>
                            <div style="font-size:.82rem;color:#64748b;margin-top:.2rem;">
                                {{ $row->tx_count }} عملية — <strong style="color:#0284c7;">{{ number_format((float) $row->total_amount, 2) }} ريال</strong>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- أدوات البحث والتصفية --}}
        <form method="GET" class="card" style="padding:1.25rem;margin-bottom:1.5rem;">
            <div style="display:flex;gap:.85rem;flex-wrap:wrap;align-items:flex-end;">
                <div style="flex:1;min-width:200px;">
                    <label style="display:block;margin-bottom:.3rem;font-size:.83rem;font-weight:600;">بحث (مرجع، استرداد، طلب، هاتف)</label>
                    <input type="search" name="search" class="form-control" value="{{ request('search') }}" placeholder="ابحث بالرقم المرجعي أو رقم الطلب...">
                </div>
                <div style="min-width:160px;">
                    <label style="display:block;margin-bottom:.3rem;font-size:.83rem;font-weight:600;">الخدمة</label>
                    <select name="service_id" class="form-control">
                        <option value="">كل الخدمات</option>
                        @foreach($services ?? [] as $svc)
                            <option value="{{ $svc->id }}" @selected((string) request('service_id') === (string) $svc->id)>{{ $svc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="min-width:135px;">
                    <label style="display:block;margin-bottom:.3rem;font-size:.83rem;font-weight:600;">المحفظة</label>
                    <select name="wallet" class="form-control">
                        <option value="">الكل</option>
                        <option value="jaib" @selected(request('wallet') === 'jaib')>جيب (Jaib)</option>
                        <option value="jawali" @selected(request('wallet') === 'jawali')>جوالي (Jawali)</option>
                    </select>
                </div>
                <div style="min-width:140px;">
                    <label style="display:block;margin-bottom:.3rem;font-size:.83rem;font-weight:600;">الحالة</label>
                    <select name="status" class="form-control">
                        <option value="">كل الحالات</option>
                        <option value="SUCCESS" @selected(request('status') === 'SUCCESS')>ناجحة</option>
                        <option value="FAILED" @selected(request('status') === 'FAILED')>فاشلة</option>
                        <option value="PENDING" @selected(request('status') === 'PENDING')>قيد المعالجة</option>
                        <option value="CANCELLED" @selected(request('status') === 'CANCELLED')>ملغاة</option>
                        <option value="REFUNDED" @selected(request('status') === 'REFUNDED')>مستردة</option>
                        <option value="EXPIRED" @selected(request('status') === 'EXPIRED')>منتهية</option>
                        <option value="ALREADY_USED" @selected(request('status') === 'ALREADY_USED')>مستخدمة مسبقاً</option>
                    </select>
                </div>
                <div style="min-width:135px;">
                    <label style="display:block;margin-bottom:.3rem;font-size:.83rem;font-weight:600;">من تاريخ</label>
                    <input type="date" name="from" class="form-control" value="{{ request('from') }}">
                </div>
                <div style="min-width:135px;">
                    <label style="display:block;margin-bottom:.3rem;font-size:.83rem;font-weight:600;">إلى تاريخ</label>
                    <input type="date" name="to" class="form-control" value="{{ request('to') }}">
                </div>
                <div>
                    <button type="submit" class="btn btn-primary">تصفية</button>
                    @if(request()->anyFilled(['search', 'wallet', 'status', 'service_id', 'from', 'to']))
                        <a href="{{ route('admin.mock-payments.index') }}" class="btn btn-outline">إعادة ضبط</a>
                    @endif
                </div>
            </div>
        </form>

        {{-- جدول العمليات --}}
        <div class="card" style="padding:1rem;overflow-x:auto;margin-bottom:1.75rem;">
            <table class="table" style="width:100%;font-size:.87rem;border-collapse:collapse;">
                <thead>
                    <tr style="border-bottom:2px solid #e2e8f0;text-align:right;">
                        <th style="padding:.7rem;">المرجع الفريد</th>
                        <th style="padding:.7rem;">الطلب والخدمة</th>
                        <th style="padding:.7rem;">المواطن</th>
                        <th style="padding:.7rem;">المحفظة</th>
                        <th style="padding:.7rem;">المبلغ</th>
                        <th style="padding:.7rem;">الحالة</th>
                        <th style="padding:.7rem;">التاريخ</th>
                        <th style="padding:.7rem;">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        @php
                            $badgeBg = match($payment->status) {
                                'SUCCESS' => '#dcfce7;color:#166534;border:1px solid #86efac',
                                'FAILED' => '#fee2e2;color:#991b1b;border:1px solid #fca5a5',
                                'PENDING' => '#fef9c3;color:#854d0e;border:1px solid #fde047',
                                'REFUNDED' => '#fef3c7;color:#92400e;border:1px solid #fcd34d',
                                'CANCELLED' => '#e2e8f0;color:#334155;border:1px solid #cbd5e1',
                                default => '#f1f5f9;color:#475569;border:1px solid #cbd5e1',
                            };
                            $canRefund = $payment->status === 'SUCCESS'
                                && ! $payment->application?->issuedDocument
                                && $payment->application?->status !== 'completed';
                        @endphp
                        <tr style="border-bottom:1px solid #f1f5f9;">
                            <td style="padding:.7rem;font-family:monospace;font-weight:600;">
                                <bdi>{{ $payment->transaction_reference }}</bdi>
                                @if($payment->refund_reference)
                                    <small style="display:block;color:#92400e;">استرداد: {{ $payment->refund_reference }}</small>
                                @endif
                            </td>
                            <td style="padding:.7rem;">
                                <bdi style="font-family:monospace;">{{ $payment->application?->reference ?? '—' }}</bdi>
                                <small style="display:block;color:#64748b;">{{ $payment->application?->service?->name ?? $payment->application?->service_name ?? '' }}</small>
                            </td>
                            <td style="padding:.7rem;">
                                {{ $payment->application?->citizen?->name ?? $payment->user?->name ?? '—' }}
                                <small style="display:block;color:#64748b;font-family:monospace;"><bdi>{{ $payment->phone_number }}</bdi></small>
                            </td>
                            <td style="padding:.7rem;">
                                <span style="display:inline-block;padding:.18rem .5rem;border-radius:4px;font-size:.78rem;font-weight:600;background:{{ $payment->wallet_type === 'jaib' ? '#ea580c' : '#0d9488' }};color:#fff;">
                                    {{ $payment->wallet_type === 'jaib' ? 'جيب' : 'جوالي' }}
                                </span>
                            </td>
                            <td style="padding:.7rem;font-weight:600;">{{ $payment->amount }} {{ $payment->currency }}</td>
                            <td style="padding:.7rem;">
                                <span style="display:inline-block;padding:.18rem .5rem;border-radius:4px;font-size:.76rem;font-weight:700;background:{{ $badgeBg }};">
                                    {{ $payment->statusLabel() }}
                                </span>
                                @if($payment->refund_reason)
                                    <small style="display:block;color:#92400e;font-size:.74rem;margin-top:.2rem;">{{ $payment->refund_reason }}</small>
                                @elseif($payment->failure_reason)
                                    <small style="display:block;color:#dc2626;font-size:.74rem;margin-top:.2rem;">{{ $payment->failure_reason }}</small>
                                @endif
                            </td>
                            <td style="padding:.7rem;font-size:.78rem;color:#64748b;" dir="ltr">{{ $payment->created_at->format('Y-m-d H:i') }}</td>
                            <td style="padding:.7rem;">
                                <div style="display:flex;flex-direction:column;gap:.35rem;">
                                    <div style="display:flex;gap:.3rem;flex-wrap:wrap;">
                                        @if($payment->status === 'SUCCESS' && $payment->citizen_service_request_id)
                                            <a href="{{ route('citizen.applications.payment-receipt.pdf', $payment->citizen_service_request_id) }}" class="btn btn-outline" style="padding:.2rem .45rem;font-size:.75rem;">PDF</a>
                                        @endif
                                        @if($payment->verification_token)
                                            <a href="{{ route('payments.verify.token', ['token' => $payment->verification_token]) }}" class="btn btn-outline" style="padding:.2rem .45rem;font-size:.75rem;" target="_blank" rel="noopener">QR</a>
                                        @endif
                                    </div>
                                    @if($canRefund)
                                        <form method="POST" action="{{ route('admin.mock-payments.refund', $payment->id) }}" style="display:flex;gap:.3rem;align-items:center;">
                                            @csrf
                                            <input type="text" name="reason" class="form-control" placeholder="سبب الاسترداد" required maxlength="255" style="padding:.25rem .45rem;font-size:.76rem;min-width:110px;">
                                            <button type="submit" class="btn btn-outline" style="padding:.25rem .5rem;font-size:.75rem;color:#b45309;border-color:#f59e0b;white-space:nowrap;">استرداد</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align:center;padding:2rem;color:#64748b;">لا توجد عمليات دفع مسجلة مطابقة للبحث.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div style="margin-top:1.25rem;">
                {{ $payments->links() }}
            </div>
        </div>

        {{-- إدارة حسابات المحافظ التجريبية والأرصدة --}}
        @if(isset($walletAccounts) && $walletAccounts->isNotEmpty())
            <div class="card" style="padding:1.25rem;overflow-x:auto;">
                <h2 style="font-size:1.1rem;margin:0 0 .85rem 0;">حسابات المحافظ التجريبية والأرصدة (للاختبار)</h2>
                <table class="table" style="width:100%;font-size:.86rem;border-collapse:collapse;">
                    <thead>
                        <tr style="border-bottom:2px solid #e2e8f0;text-align:right;">
                            <th style="padding:.65rem;">رقم الحساب</th>
                            <th style="padding:.65rem;">المحفظة</th>
                            <th style="padding:.65rem;">صاحب الحساب</th>
                            <th style="padding:.65rem;">الهاتف</th>
                            <th style="padding:.65rem;">الرصيد</th>
                            <th style="padding:.65rem;">الحالة</th>
                            <th style="padding:.65rem;">شحن / تغيير الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($walletAccounts as $acc)
                            <tr style="border-bottom:1px solid #f1f5f9;">
                                <td style="padding:.65rem;font-family:monospace;font-weight:600;"><bdi>{{ $acc->account_number }}</bdi></td>
                                <td style="padding:.65rem;">{{ $acc->walletLabel() }}</td>
                                <td style="padding:.65rem;">{{ $acc->holder_name }} @if($acc->is_demo_preset)<small style="color:#0284c7;">(حساب اختبار قياسي)</small>@endif</td>
                                <td style="padding:.65rem;font-family:monospace;"><bdi>{{ $acc->phone_number }}</bdi></td>
                                <td style="padding:.65rem;font-weight:700;color:#0284c7;">{{ number_format((float) $acc->balance, 2) }} {{ $acc->currency }}</td>
                                <td style="padding:.65rem;">{{ $acc->statusLabel() }}</td>
                                <td style="padding:.65rem;">
                                    <div style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:center;">
                                        <form method="POST" action="{{ route('admin.mock-wallets.topup', $acc->id) }}" style="display:flex;gap:.3rem;">
                                            @csrf
                                            <input type="number" name="amount" class="form-control" value="10000" min="1" max="500000" style="width:95px;padding:.25rem .4rem;font-size:.78rem;" required>
                                            <button type="submit" class="btn btn-outline" style="padding:.25rem .5rem;font-size:.76rem;">شحن</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.mock-wallets.status', $acc->id) }}" style="display:flex;gap:.3rem;">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" class="form-control" style="padding:.25rem .4rem;font-size:.76rem;">
                                                <option value="active" @selected($acc->status === 'active')>نشط</option>
                                                <option value="frozen" @selected($acc->status === 'frozen')>مجمّد</option>
                                                <option value="suspended" @selected($acc->status === 'suspended')>موقوف</option>
                                            </select>
                                            <button type="submit" class="btn btn-outline" style="padding:.25rem .5rem;font-size:.76rem;">حفظ</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</section>
@endsection
