@extends('layouts.public')
@section('title', 'الرسوم والمدفوعات - منصة الإصدار الآلي')
@section('content')
<section class="section">
    <div class="container">
        <div class="ops-page-head">
            <h1>الرسوم والمدفوعات</h1>
            <p class="ops-help">
                @if($employee)
                    راجع الالتزامات المالية للطلبات المسندة إلى صلاحياتك، وافتح تفاصيل الطلب لتسجيل السداد اليدوي أو مراجعة الإيصالات.
                @else
                    تابع رسوم طلباتك وسددها عبر منظومة الدفع الإلكتروني التجريبي (جيب / جوالي) أو راجع سجل عملياتك وإيصالاتك.
                @endif
            </p>
        </div>

        @include('operations.messages')

        @if(! $employee)
            <div class="card" style="padding:1rem 1.25rem;margin-bottom:1.25rem;background:#f0f9ff;border:1px solid #bae6fd;">
                <strong>تنبيه بيئة المحاكاة:</strong>
                منظومة الدفع الإلكتروني التجريبي (محفظتا جيب وجوالي) مستقلة تمامًا عن المحافظ الحقيقية ولا تطلب كلمات مرور أو رموز تحقق حقيقية، مع الإبقاء على خيارات السداد اليدوي والبريدي.
            </div>

            {{-- محافظ المواطن التجريبية --}}
            @if(isset($walletAccounts) && $walletAccounts->isNotEmpty())
                <h2 style="margin-bottom:.75rem;">محافظي الإلكترونية التجريبية</h2>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1rem;margin-bottom:1.75rem;">
                    @foreach($walletAccounts as $wallet)
                        <article class="card ops-card" style="padding:1.25rem;border-top:3px solid {{ $wallet->wallet_type === 'jaib' ? '#ea580c' : '#0d9488' }};">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.5rem;">
                                <strong>{{ $wallet->walletLabel() }}</strong>
                                <span style="padding:.2rem .55rem;border-radius:4px;font-size:.78rem;font-weight:700;background:{{ $wallet->isActive() ? '#dcfce7;color:#166534' : '#fee2e2;color:#991b1b' }};">
                                    {{ $wallet->statusLabel() }}
                                </span>
                            </div>
                            <p style="margin:.25rem 0;font-size:.86rem;color:#475569;">رقم الحساب التجريبي: <bdi style="font-family:monospace;">{{ $wallet->account_number }}</bdi></p>
                            <p style="margin:.25rem 0;font-size:.86rem;color:#475569;">رقم الجوال: <bdi style="font-family:monospace;">{{ $wallet->phone_number }}</bdi></p>
                            <p style="margin:.6rem 0;font-size:1.3rem;font-weight:700;color:#0284c7;">
                                الرصيد: {{ number_format((float) $wallet->balance, 2) }} {{ $wallet->currency }}
                            </p>
                            <form method="POST" action="{{ route('citizen.mock-wallets.topup', $wallet->id) }}" style="display:flex;gap:.5rem;margin-top:.75rem;">
                                @csrf
                                <input type="number" name="amount" class="form-control" value="10000" min="1" max="500000" step="1" required aria-label="مبلغ الشحن التجريبي">
                                <button type="submit" class="btn btn-outline" style="white-space:nowrap;">شحن تجريبي</button>
                            </form>
                        </article>
                    @endforeach
                </div>
            @endif
        @endif

        <h2 style="margin-bottom:.75rem;">الالتزامات والرسوم المسجلة للطلبات</h2>
        @forelse($charges as $charge)
            @php
                $successWallet = $charge->mockWalletPayments->where('status', 'SUCCESS')->sortByDesc('id')->first();
                $canPayNow = ! $employee && in_array($charge->status, ['due', 'refunded'], true) && (float) $charge->amount > 0;
            @endphp
            <article class="card ops-card mb-3" style="padding:1.25rem 1.5rem;">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:.75rem;">
                    <div>
                        <h3 style="margin:0 0 .35rem 0;">{{ $charge->application->service?->name ?? $charge->application->service_name }}</h3>
                        <p style="margin:.2rem 0;">
                            الطلب <bdi style="font-family:monospace;font-weight:600;">{{ $charge->application->reference }}</bdi>
                            — الرسوم: <strong>{{ $charge->amount }} {{ $charge->currency }}</strong>
                            — الحالة: <strong>{{ $charge->statusLabel() }}</strong>
                        </p>
                        <p style="margin:.2rem 0;font-size:.88rem;color:#475569;">
                            المتبقي: {{ in_array($charge->status, ['due', 'refunded'], true) ? $charge->amount : '0.00' }} {{ $charge->currency }}
                        </p>
                        @if($charge->payment)
                            <p style="margin:.2rem 0;font-size:.86rem;">سداد يدوي موثق — تاريخ السداد {{ $charge->payment->paid_at->format('Y-m-d') }} — مرجع الإيصال <bdi style="font-family:monospace;">{{ $charge->payment->receipt_reference }}</bdi></p>
                        @elseif($successWallet)
                            <p style="margin:.2rem 0;font-size:.86rem;color:#166534;">
                                سداد إلكتروني عبر {{ $successWallet->walletLabel() }} — المرجع: <bdi style="font-family:monospace;">{{ $successWallet->transaction_reference }}</bdi>
                                @if($successWallet->paid_at)
                                    — {{ $successWallet->paid_at->format('Y-m-d H:i') }}
                                @endif
                            </p>
                        @elseif($charge->postalCollection)
                            <p style="margin:.2rem 0;font-size:.86rem;">تحصيل بريدي تجريبي — مرجع السند <bdi style="font-family:monospace;">{{ $charge->postalCollection->receipt_reference }}</bdi></p>
                        @endif
                    </div>

                    <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;">
                        @if($canPayNow)
                            <button type="button" class="btn btn-primary" data-open-payment-modal="{{ $charge->citizen_service_request_id }}">
                                الدفع الإلكتروني التجريبي
                            </button>
                        @endif
                        @if(! $employee && $charge->status === 'paid')
                            <a href="{{ route('citizen.applications.payment-receipt.pdf', $charge->citizen_service_request_id) }}" class="btn btn-primary">
                                تحميل الإيصال PDF
                            </a>
                            @if($successWallet?->verification_token)
                                <a href="{{ route('payments.verify.token', ['token' => $successWallet->verification_token]) }}" class="btn btn-outline" target="_blank" rel="noopener">
                                    التحقق من QR
                                </a>
                            @endif
                        @endif
                        <a href="{{ route(($employee ? 'employee' : 'citizen').'.applications.operations', $charge->citizen_service_request_id) }}" class="btn btn-outline">
                            تفاصيل رسوم الطلب
                        </a>
                    </div>
                </div>
            </article>
        @empty
            <p class="card" style="padding:1.25rem;">لا توجد التزامات مالية مسجلة حاليًا.</p>
        @endforelse

        <div style="margin-block:1rem;">{{ $charges->links() }}</div>

        {{-- سجل عمليات الدفع الإلكتروني للمواطن --}}
        @if(! $employee && isset($walletPayments) && $walletPayments->isNotEmpty())
            <h2 style="margin:1.75rem 0 .75rem;">سجل عمليات الدفع الإلكتروني</h2>
            <div class="card" style="padding:1rem;overflow-x:auto;">
                <table class="table" style="width:100%;font-size:.88rem;border-collapse:collapse;">
                    <thead>
                        <tr style="border-bottom:2px solid #e2e8f0;text-align:right;">
                            <th style="padding:.65rem;">الرقم المرجعي</th>
                            <th style="padding:.65rem;">الطلب / الخدمة</th>
                            <th style="padding:.65rem;">المحفظة</th>
                            <th style="padding:.65rem;">المبلغ</th>
                            <th style="padding:.65rem;">الحالة</th>
                            <th style="padding:.65rem;">التاريخ</th>
                            <th style="padding:.65rem;">الإيصال والتحقق</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($walletPayments as $wp)
                            @php
                                $badgeStyle = match($wp->status) {
                                    'SUCCESS' => 'background:#dcfce7;color:#166534;border:1px solid #86efac',
                                    'FAILED' => 'background:#fee2e2;color:#991b1b;border:1px solid #fca5a5',
                                    'REFUNDED' => 'background:#fef3c7;color:#92400e;border:1px solid #fcd34d',
                                    'CANCELLED' => 'background:#e2e8f0;color:#334155;border:1px solid #cbd5e1',
                                    'PENDING' => 'background:#fef9c3;color:#854d0e;border:1px solid #fde047',
                                    default => 'background:#f1f5f9;color:#475569;border:1px solid #cbd5e1',
                                };
                            @endphp
                            <tr style="border-bottom:1px solid #f1f5f9;">
                                <td style="padding:.65rem;font-family:monospace;font-weight:600;"><bdi>{{ $wp->transaction_reference }}</bdi></td>
                                <td style="padding:.65rem;">
                                    <bdi style="font-family:monospace;">{{ $wp->application?->reference ?? '—' }}</bdi>
                                    <small style="display:block;color:#64748b;">{{ $wp->application?->service?->name ?? $wp->application?->service_name ?? '' }}</small>
                                </td>
                                <td style="padding:.65rem;">{{ $wp->walletLabel() }}</td>
                                <td style="padding:.65rem;font-weight:600;">{{ $wp->amount }} {{ $wp->currency }}</td>
                                <td style="padding:.65rem;">
                                    <span style="display:inline-block;padding:.18rem .5rem;border-radius:4px;font-size:.76rem;font-weight:700;{{ $badgeStyle }}">
                                        {{ $wp->statusLabel() }}
                                    </span>
                                    @if($wp->refund_reason)
                                        <small style="display:block;color:#92400e;font-size:.75rem;margin-top:.2rem;">استرداد: {{ $wp->refund_reason }}</small>
                                    @elseif($wp->failure_reason)
                                        <small style="display:block;color:#dc2626;font-size:.75rem;margin-top:.2rem;">{{ $wp->failure_reason }}</small>
                                    @endif
                                </td>
                                <td style="padding:.65rem;font-size:.8rem;color:#64748b;" dir="ltr">{{ ($wp->paid_at ?? $wp->created_at)->format('Y-m-d H:i') }}</td>
                                <td style="padding:.65rem;">
                                    @if($wp->status === 'SUCCESS')
                                        <a href="{{ route('citizen.applications.payment-receipt.pdf', $wp->citizen_service_request_id) }}" class="btn btn-outline" style="padding:.25rem .55rem;font-size:.78rem;">PDF</a>
                                    @endif
                                    @if($wp->verification_token)
                                        <a href="{{ route('payments.verify.token', ['token' => $wp->verification_token]) }}" class="btn btn-outline" style="padding:.25rem .55rem;font-size:.78rem;" target="_blank" rel="noopener">QR</a>
                                    @endif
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
