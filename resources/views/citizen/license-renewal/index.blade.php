@extends('layouts.public')
@section('title', 'تجديد رخصة القيادة - منصة الإصدار الآلي')
@push('styles')
<style>
.lr-stepper { display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: .5rem; }
.lr-step-btn {
    padding: .65rem .55rem; border-radius: 8px; border: 1px solid #cbd5e1;
    background: #f8fafc; color: #475569; font-size: .8rem; font-weight: 700;
    text-align: center; cursor: pointer; transition: all .15s ease; width: 100%;
}
.lr-step-btn:hover:not(:disabled) { border-color: #0284c7; color: #0369a1; background: #f0f9ff; }
.lr-step-btn.is-current { background: #0284c7; color: #fff; border-color: #0284c7; box-shadow: 0 2px 6px rgba(2,132,199,.25); }
.lr-step-btn.is-done { background: #dcfce7; color: #166534; border-color: #86efac; }
.lr-step-btn.is-locked { opacity: .55; cursor: not-allowed; }
.lr-panel-footer { display: flex; justify-content: space-between; align-items: center; gap: .75rem; flex-wrap: wrap; margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid #e2e8f0; }
.lr-panel-head { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: .5rem; margin-bottom: 1rem; }
</style>
@endpush
@push('scripts')
<script src="{{ asset('js/license-renewal-wizard.js') }}?v={{ filemtime(public_path('js/license-renewal-wizard.js')) }}" defer></script>
@endpush
@section('content')
@php
    $steps = [
        1 => 'الرخصة والبيانات',
        2 => 'المخالفات المرورية',
        3 => 'الفحص الطبي',
        4 => 'المدة والرسوم',
        5 => 'السداد (جيب/جوالي)',
        6 => 'تأكيد وإرسال',
        7 => 'المتابعة والإصدار',
    ];
    $renewableLicenses = $licenses->where('is_renewable', true);
    $historicalLicenses = $licenses->where('is_renewable', false);
    $activeLicenseItem = $renewableLicenses->firstWhere('id', $selectedLicenseId) ?? $renewableLicenses->first();
@endphp
<section class="section">
    <div class="container" style="max-width:980px;"
         data-lr-wizard
         data-progress-url="{{ route('citizen.license-renewal.progress') }}"
         data-initial-step="{{ $currentStep }}"
         data-max-unlocked="{{ $maxUnlockedStep }}"
         data-has-renewable="{{ $hasRenewableLicense ? '1' : '0' }}"
         data-has-unpaid-violations="{{ $violations['has_unpaid'] ? '1' : '0' }}"
         data-medical-verified="{{ $medical['verified'] ? '1' : '0' }}"
         data-has-active-request="{{ $activeRequest ? '1' : '0' }}"
         data-charge-paid="{{ $chargePaid ? '1' : '0' }}"
         data-confirmed="{{ $confirmed ? '1' : '0' }}">

        <div class="ops-page-head" style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem;">
            <div>
                <h1>خدمة تجديد رخصة القيادة الإلكترونية</h1>
                <p class="ops-help">رحلة متدرجة خطوة بخطوة — يتم التحقق من كل شرط تلقائيًا وحفظ تقدمك أثناء التنقل.</p>
            </div>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;">
                <span data-lr-save-status style="font-size:.8rem;color:#0f766e;font-weight:600;opacity:.65;transition:opacity .2s;">حفظ تلقائي مفعّل</span>
                <a href="{{ route('citizen.payments.index') }}" class="btn btn-outline">محافظي ومدفوعاتي</a>
                <a href="{{ route('citizen.notifications.index') }}" class="btn btn-outline">الإشعارات</a>
            </div>
        </div>

        @include('operations.messages')

        @if($errors->any())
            <div class="card" style="padding:1rem 1.25rem;margin-bottom:1rem;background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;">
                <strong>يرجى مراجعة الملاحظات التالية:</strong>
                <ul style="margin:.4rem 0 0;padding-inline-start:1.25rem;">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- شريط الخطوات التفاعلي (7 خطوات) --}}
        <nav class="card" style="padding:1rem 1.15rem;margin-bottom:1.25rem;" aria-label="مراحل تجديد رخصة القيادة">
            <div class="lr-stepper">
                @foreach($steps as $num => $label)
                    <button type="button"
                            class="lr-step-btn {{ $currentStep === $num ? 'is-current' : ($num < $maxUnlockedStep ? 'is-done' : ($num > $maxUnlockedStep ? 'is-locked' : '')) }}"
                            data-lr-goto="{{ $num }}"
                            @disabled($num > $maxUnlockedStep)>
                        {{ $num < $maxUnlockedStep ? '✓' : $num }}. {{ $label }}
                    </button>
                @endforeach
            </div>
        </nav>

        {{-- تنبيه فوري عند محاولة التقدم قبل استيفاء شرط المرحلة --}}
        <div data-lr-step-alert hidden role="alert" style="padding:.85rem 1.1rem;margin-bottom:1.1rem;border-radius:8px;background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;font-weight:600;font-size:.9rem;"></div>

        {{-- ================= المرحلة 1: استرجاع الرخصة الحالية وبيانات صاحبها ================= --}}
        <section class="card ops-card" data-lr-panel="1" @if($currentStep !== 1) hidden @endif style="padding:1.5rem;">
            <div class="lr-panel-head">
                <h2 style="margin:0;font-size:1.15rem;">المرحلة 1 من 7: بيانات صاحب الرخصة واختيار الرخصة الحالية</h2>
                <span style="font-size:.82rem;color:#64748b;">استرجاع تلقائي من السجل المدني وسجل المرور</span>
            </div>

            <div style="display:flex;gap:1.25rem;flex-wrap:wrap;align-items:center;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:1rem;margin-bottom:1.25rem;">
                @if($holder['has_portrait'])
                    <img src="{{ route('citizen.license-renewal.portrait') }}" alt="صورة صاحب الرخصة" style="width:82px;height:96px;object-fit:cover;border-radius:8px;border:2px solid #cbd5e1;">
                @else
                    <div style="width:82px;height:96px;border-radius:8px;background:#e2e8f0;color:#334155;display:flex;align-items:center;justify-content:center;font-size:1.5rem;font-weight:700;">
                        {{ mb_substr($holder['profile']['name_ar'] ?? $citizen->name, 0, 1) }}
                    </div>
                @endif
                <div style="flex:1;min-width:220px;display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:.5rem .9rem;font-size:.88rem;">
                    <div><span style="color:#64748b;">الاسم الكامل:</span> <strong>{{ $holder['profile']['name_ar'] ?? $citizen->name }}</strong></div>
                    <div><span style="color:#64748b;">الرقم الوطني:</span> <bdi style="font-family:monospace;font-weight:600;">{{ $holder['profile']['national_id'] ?? '—' }}</bdi></div>
                    <div><span style="color:#64748b;">تاريخ الميلاد:</span> <bdi>{{ $holder['profile']['birth_date'] ?? '—' }}</bdi></div>
                    <div><span style="color:#64748b;">الجنسية:</span> {{ $holder['profile']['nationality'] ?? 'اليمنية' }}</div>
                    <div><span style="color:#64748b;">رقم الجوال:</span> <bdi style="font-family:monospace;">{{ $holder['profile']['phone'] ?? $citizen->phone ?? '—' }}</bdi></div>
                </div>
            </div>

            @if($renewableLicenses->isEmpty())
                <div style="padding:1rem;background:#fef3c7;border:1px solid #fcd34d;border-radius:8px;color:#92400e;">
                    لا توجد رخصة قيادة مؤهلة للتجديد في حسابك حاليًا (وفق شروط الصلاحية ونافذة التجديد المعتمدة).
                    يمكنك التقديم على <a href="{{ route('citizen.license.index') }}" style="font-weight:700;text-decoration:underline;">إصدار رخصة القيادة لأول مرة</a>.
                </div>
            @else
                <p style="font-size:.9rem;color:#334155;margin:0 0 .75rem 0;">اختر الرخصة المؤهلة للتجديد (تبقى رخصتك الحالية سارية حتى صدور الرخصة المجددة):</p>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(290px,1fr));gap:.9rem;">
                    @foreach($renewableLicenses as $lic)
                        @php($isSelected = (int) $lic['id'] === (int) $selectedLicenseId || ($selectedLicenseId === 0 && $loop->first))
                        <label data-lr-license-card style="cursor:pointer;display:block;padding:1rem;border-radius:10px;border:2px solid {{ $isSelected ? '#0284c7' : '#cbd5e1' }};background:{{ $isSelected ? '#f0f9ff' : '#fff' }};">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;margin-bottom:.5rem;">
                                <span>
                                    <input type="radio" name="wizard_license_id" value="{{ $lic['id'] }}" @checked($isSelected)>
                                    <strong style="font-family:monospace;font-size:1rem;margin-inline-start:.35rem;"><bdi>{{ $lic['license_number'] }}</bdi></strong>
                                </span>
                                <span style="padding:.18rem .55rem;border-radius:4px;font-size:.76rem;font-weight:700;background:#dcfce7;color:#166534;">
                                    {{ $lic['status_label'] }}
                                </span>
                            </div>
                            <div style="font-size:.86rem;color:#334155;line-height:1.75;">
                                <div>فئة الرخصة: <strong>{{ $lic['license_class'] }}</strong></div>
                                <div>تاريخ الإصدار: <bdi>{{ $lic['issued_at'] ?? '—' }}</bdi></div>
                                <div>تاريخ الانتهاء: <bdi><strong>{{ $lic['expires_at'] ?? '—' }}</strong></bdi>
                                    @if($lic['days_left'] !== null)
                                        <small style="color:#0369a1;">({{ $lic['days_left'] >= 0 ? 'متبقي '.$lic['days_left'].' يومًا' : 'منتهية منذ '.abs($lic['days_left']).' يومًا' }})</small>
                                    @endif
                                </div>
                            </div>
                        </label>
                    @endforeach
                </div>
            @endif

            @if($historicalLicenses->isNotEmpty())
                <details style="margin-top:1.1rem;">
                    <summary style="cursor:pointer;font-size:.86rem;font-weight:600;color:#475569;">سجل الرخص السابقة وغير المؤهلة ({{ $historicalLicenses->count() }})</summary>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:.75rem;margin-top:.65rem;">
                        @foreach($historicalLicenses as $hlic)
                            <div style="padding:.8rem;border-radius:8px;border:1px solid #cbd5e1;background:#f8fafc;font-size:.83rem;">
                                <strong><bdi style="font-family:monospace;">{{ $hlic['license_number'] }}</bdi></strong> — {{ $hlic['status_label'] }}
                                <div style="color:#475569;margin-top:.2rem;">الفئة: {{ $hlic['license_class'] }} | الانتهاء: {{ $hlic['expires_at'] ?? '—' }}</div>
                                @if($hlic['ineligible_reason'])<small style="color:#64748b;">{{ $hlic['ineligible_reason'] }}</small>@endif
                            </div>
                        @endforeach
                    </div>
                </details>
            @endif

            <div class="lr-panel-footer">
                <span></span>
                <button type="button" class="btn btn-primary" data-lr-next @disabled(! $hasRenewableLicense)>
                    التالي: التحقق من المخالفات المرورية ←
                </button>
            </div>
        </section>

        {{-- ================= المرحلة 2: التحقق من المخالفات المرورية وسدادها عبر جيب/جوالي + OTP ================= --}}
        <section class="card ops-card" data-lr-panel="2" @if($currentStep !== 2) hidden @endif style="padding:1.5rem;">
            <div class="lr-panel-head">
                <h2 style="margin:0;font-size:1.15rem;">المرحلة 2 من 7: التحقق من المخالفات المرورية وسدادها</h2>
                @if(! $violations['has_unpaid'])
                    <span style="padding:.22rem .65rem;border-radius:6px;background:#dcfce7;color:#166534;font-size:.82rem;font-weight:700;">✓ السجل المروري خالٍ من المخالفات</span>
                @else
                    <span style="padding:.22rem .65rem;border-radius:6px;background:#fee2e2;color:#991b1b;font-size:.82rem;font-weight:700;">
                        توجد {{ $violations['unpaid_count'] }} مخالفات غير مسددة ({{ $violations['unpaid_total'] }} ريال)
                    </span>
                @endif
            </div>

            @if($violations['has_unpaid'])
                <p style="font-size:.88rem;color:#475569;margin-top:0;">
                    لا يمكن الانتقال للمرحلة التالية قبل سداد المخالفات المستحقة. سدد كل مخالفة عبر محفظة <strong>جيب</strong> أو <strong>جوالي</strong> بتأكيد <strong>OTP</strong> وإصدار إيصال فوري.
                </p>
                <div style="display:flex;gap:1rem;flex-wrap:wrap;margin-bottom:1rem;font-size:.85rem;background:#f8fafc;padding:.65rem .9rem;border-radius:8px;border:1px solid #e2e8f0;">
                    <span>رصيد محفظة جيب: <strong style="color:#0284c7;">{{ number_format((float) $walletAccounts['jaib']->balance, 2) }} ريال</strong></span>
                    <span>رصيد محفظة جوالي: <strong style="color:#0f766e;">{{ number_format((float) $walletAccounts['jawali']->balance, 2) }} ريال</strong></span>
                </div>

                @foreach($violations['unpaid'] as $v)
                    @php($hasActiveOtp = $v->payment_otp_code && $v->payment_otp_expires_at && $v->payment_otp_expires_at->isFuture())
                    <div style="border:1px solid #fca5a5;background:#fff5f5;border-radius:10px;padding:1rem;margin-bottom:.85rem;">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:.75rem;">
                            <div>
                                <strong>مخالفة رقم <bdi style="font-family:monospace;">{{ $v->violation_number }}</bdi></strong>
                                — <span style="color:#dc2626;font-weight:700;">{{ $v->amount }} {{ $v->currency }}</span>
                                <div style="font-size:.85rem;color:#475569;margin-top:.2rem;">
                                    {{ $v->description }} @if($v->location) — {{ $v->location }} @endif ({{ $v->violation_date?->format('Y-m-d') ?? '—' }})
                                </div>
                            </div>
                            <form method="POST" action="{{ route('citizen.license-renewal.violations.otp', $v->id) }}" style="display:flex;gap:.45rem;align-items:center;flex-wrap:wrap;">
                                @csrf
                                <select name="wallet_type" class="form-control" style="width:auto;min-width:130px;padding:.35rem .55rem;font-size:.84rem;">
                                    <option value="jaib" @selected($v->wallet_type === 'jaib')>محفظة جيب</option>
                                    <option value="jawali" @selected($v->wallet_type === 'jawali')>محفظة جوالي</option>
                                </select>
                                <button type="submit" class="btn btn-primary" style="padding:.4rem .8rem;font-size:.84rem;">طلب OTP للسداد</button>
                            </form>
                        </div>

                        @if($hasActiveOtp || session('violation_otp_id') === $v->id)
                            <div style="margin-top:.8rem;padding:.75rem;background:#f0f9ff;border:1px dashed #0284c7;border-radius:8px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem;">
                                <div style="font-size:.85rem;color:#0369a1;">
                                    رمز OTP التجريبي:
                                    <strong style="font-family:monospace;font-size:1.1rem;letter-spacing:2px;"><bdi>{{ $v->payment_otp_code ?? session('violation_otp_code') }}</bdi></strong>
                                </div>
                                <form method="POST" action="{{ route('citizen.license-renewal.violations.confirm', $v->id) }}" style="display:flex;gap:.45rem;align-items:center;">
                                    @csrf
                                    <input type="text" name="otp_code" class="form-control" value="{{ $v->payment_otp_code ?? session('violation_otp_code') }}" placeholder="أدخل رمز OTP" required maxlength="10" style="width:140px;padding:.35rem .55rem;">
                                    <button type="submit" class="btn btn-primary" style="padding:.4rem .85rem;font-size:.84rem;">تأكيد سداد المخالفة</button>
                                </form>
                            </div>
                        @endif
                    </div>
                @endforeach
            @else
                <div style="padding:1rem;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;color:#166534;font-weight:600;">
                    ✓ تم التحقق من النظام المروري التجريبي: لا توجد مخالفات مرورية غير مسددة تعيق التجديد.
                </div>
            @endif

            @if($violations['paid']->isNotEmpty())
                <details style="margin-top:1rem;">
                    <summary style="cursor:pointer;font-size:.86rem;font-weight:600;color:#475569;">المخالفات المسددة وإيصالاتها ({{ $violations['paid']->count() }})</summary>
                    <div style="margin-top:.6rem;">
                        @foreach($violations['paid'] as $pv)
                            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;padding:.55rem .75rem;border-bottom:1px solid #f1f5f9;font-size:.84rem;">
                                <span>{{ $pv->violation_number }} — {{ $pv->description }} ({{ $pv->amount }} {{ $pv->currency }}) — مرجع: <bdi style="font-family:monospace;">{{ $pv->receipt_reference }}</bdi></span>
                                <a href="{{ route('citizen.license-renewal.violations.receipt', $pv->id) }}" class="btn btn-outline" style="padding:.2rem .55rem;font-size:.78rem;">إيصال PDF</a>
                            </div>
                        @endforeach
                    </div>
                </details>
            @endif

            <div class="lr-panel-footer">
                <button type="button" class="btn btn-outline" data-lr-prev>→ السابق: الرخصة والبيانات</button>
                <button type="button" class="btn btn-primary" data-lr-next>التالي: الفحص الطبي الإلكتروني ←</button>
            </div>
        </section>

        {{-- ================= المرحلة 3: التحقق الإلكتروني من الفحص الطبي ================= --}}
        <section class="card ops-card" data-lr-panel="3" @if($currentStep !== 3) hidden @endif style="padding:1.5rem;">
            <div class="lr-panel-head">
                <h2 style="margin:0;font-size:1.15rem;">المرحلة 3 من 7: التحقق الإلكتروني من الفحص الطبي</h2>
                @if($medical['verified'])
                    <span style="padding:.22rem .65rem;border-radius:6px;background:#dcfce7;color:#166534;font-size:.82rem;font-weight:700;">✓ فحص طبي إلكتروني معتمد</span>
                @else
                    <span style="padding:.22rem .65rem;border-radius:6px;background:#fef3c7;color:#92400e;font-size:.82rem;font-weight:700;">بانتظار الفحص الطبي</span>
                @endif
            </div>

            @if($medical['verified'])
                <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:1rem;font-size:.9rem;color:#166534;">
                    <div><strong>{{ $medical['message'] }}</strong></div>
                    <div style="margin-top:.4rem;color:#15803d;">
                        الجهة الطبية: {{ $medical['institution_name'] }} — تاريخ الفحص: <bdi>{{ $medical['examined_at'] }}</bdi> — صالح حتى: <bdi>{{ $medical['valid_until'] }}</bdi>
                    </div>
                </div>
            @else
                <p style="font-size:.88rem;color:#92400e;margin-top:0;">{{ $medical['message'] }}</p>
                <form method="POST" action="{{ route('citizen.license-renewal.verify-medical') }}" style="display:flex;gap:.6rem;flex-wrap:wrap;align-items:center;">
                    @csrf
                    <input type="text" name="medical_code" class="form-control" placeholder="أدخل كود الفحص الطبي (مثال: MED-XXXXXX)" required maxlength="32" style="max-width:300px;">
                    <button type="submit" class="btn btn-primary">التحقق من الكود الطبي</button>
                </form>
            @endif

            <div style="margin-top:1rem;padding:.75rem 1rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;font-size:.84rem;color:#475569;">
                لا يُشترط إعادة الاختبار النظري أو العملي لتجديد رخصة القيادة ما لم تنص قواعد مدة التجديد على خلاف ذلك.
            </div>

            <div class="lr-panel-footer">
                <button type="button" class="btn btn-outline" data-lr-prev>→ السابق: المخالفات المرورية</button>
                <button type="button" class="btn btn-primary" data-lr-next>التالي: اختيار المدة والرسوم ←</button>
            </div>
        </section>

        {{-- ================= المرحلة 4: اختيار مدة التجديد واحتساب الرسوم تلقائيًا ================= --}}
        <section class="card ops-card" data-lr-panel="4" @if($currentStep !== 4) hidden @endif style="padding:1.5rem;">
            <div class="lr-panel-head">
                <h2 style="margin:0;font-size:1.15rem;">المرحلة 4 من 7: اختيار مدة التجديد واحتساب الرسوم</h2>
                <span style="font-size:.82rem;color:#64748b;">تُحتسب الرسوم تلقائيًا من إعدادات الإدارة</span>
            </div>

            @if($activeRequest)
                <div style="padding:1rem;background:#f0f9ff;border:1px solid #bae6fd;border-radius:8px;margin-bottom:1rem;">
                    <strong>تم تجهيز طلب التجديد رقم <bdi style="font-family:monospace;">{{ $activeRequest->reference }}</bdi></strong>
                    <div style="margin-top:.35rem;font-size:.9rem;color:#0369a1;">
                        المدة المختارة: <strong>{{ data_get($activeRequest->request_data, 'renewal_years', 5) }} سنوات</strong> —
                        الرسوم الرسمية: <strong>{{ $activeRequest->service_fee }} {{ $activeRequest->service_currency }}</strong>
                    </div>
                </div>
                <div class="lr-panel-footer">
                    <button type="button" class="btn btn-outline" data-lr-prev>→ السابق: الفحص الطبي</button>
                    <button type="button" class="btn btn-primary" data-lr-next>التالي: الدفع الإلكتروني (جيب / جوالي) ←</button>
                </div>
            @else
                <form method="POST" action="{{ route('citizen.license-renewal.prepare') }}">
                    @csrf
                    <input type="hidden" id="lr-prepare-license-id" name="previous_document_id" value="{{ $activeLicenseItem['id'] ?? $selectedLicenseId }}">

                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(195px,1fr));gap:.8rem;margin-bottom:1.1rem;">
                        @foreach($durations as $idx => $opt)
                            @php($checked = (int) $opt->years === (int) $selectedYears || ($selectedYears === 0 && $idx === 0))
                            <label data-lr-duration-card style="cursor:pointer;border:2px solid {{ $checked ? '#0284c7' : '#cbd5e1' }};border-radius:10px;padding:1rem;background:{{ $checked ? '#f0f9ff' : '#fff' }};display:block;">
                                <input type="radio"
                                       name="renewal_years"
                                       value="{{ $opt->years }}"
                                       data-fee="{{ number_format((float) $opt->fee, 2) }}"
                                       data-currency="{{ $opt->currency }}"
                                       @checked($checked)
                                       required>
                                <strong style="margin-inline-start:.35rem;">{{ $opt->label }}</strong>
                                <div style="margin-top:.45rem;font-size:1.15rem;font-weight:700;color:#0284c7;">
                                    {{ number_format((float) $opt->fee, 2) }} {{ $opt->currency }}
                                </div>
                                <small style="color:#64748b;">مدة الصلاحية الجديدة: {{ $opt->years }} سنوات</small>
                            </label>
                        @endforeach
                    </div>

                    <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:.75rem;padding:.85rem 1rem;background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;font-size:.9rem;">
                        <div>الرسوم المحتسبة تلقائيًا: <strong data-lr-fee-summary style="color:#0284c7;">—</strong></div>
                        <div>تاريخ الانتهاء المتوقع بعد الإصدار: <strong data-lr-expiry-summary dir="ltr">—</strong></div>
                    </div>

                    <div class="lr-panel-footer">
                        <button type="button" class="btn btn-outline" data-lr-prev>→ السابق: الفحص الطبي</button>
                        <button type="submit" class="btn btn-primary" style="font-weight:700;">
                            اعتماد المدة وتجهيز الفاتورة للانتقال للسداد ←
                        </button>
                    </div>
                </form>
            @endif
        </section>

        {{-- ================= المرحلة 5: الدفع الإلكتروني عبر جيب وجوالي ================= --}}
        <section class="card ops-card" data-lr-panel="5" @if($currentStep !== 5) hidden @endif style="padding:1.5rem;">
            <div class="lr-panel-head">
                <h2 style="margin:0;font-size:1.15rem;">المرحلة 5 من 7: سداد رسوم التجديد عبر جيب وجوالي</h2>
                @if($chargePaid)
                    <span style="padding:.22rem .65rem;border-radius:6px;background:#dcfce7;color:#166534;font-size:.82rem;font-weight:700;">✓ تم سداد الرسوم</span>
                @else
                    <span style="padding:.22rem .65rem;border-radius:6px;background:#fef3c7;color:#92400e;font-size:.82rem;font-weight:700;">بانتظار السداد</span>
                @endif
            </div>

            @if($activeRequest)
                <div style="background:#f8fafc;border:1px solid #cbd5e1;border-radius:10px;padding:1.1rem;margin-bottom:1rem;">
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:.65rem;font-size:.9rem;">
                        <div>مرجع الطلب: <strong style="font-family:monospace;"><bdi>{{ $activeRequest->reference }}</bdi></strong></div>
                        <div>رقم الفاتورة: <strong style="font-family:monospace;"><bdi>{{ $activeRequest->charge?->invoice_number ?? '—' }}</bdi></strong></div>
                        <div>المبلغ المطلوب: <strong style="color:#0284c7;">{{ $activeRequest->service_fee }} {{ $activeRequest->service_currency }}</strong></div>
                        <div>رصيد جيب: <strong>{{ number_format((float) $walletAccounts['jaib']->balance, 2) }} ريال</strong></div>
                        <div>رصيد جوالي: <strong>{{ number_format((float) $walletAccounts['jawali']->balance, 2) }} ريال</strong></div>
                    </div>
                </div>

                @if(! $chargePaid)
                    <div style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:center;">
                        <button type="button" class="btn btn-primary" data-open-payment-modal="{{ $activeRequest->id }}" style="padding:.65rem 1.4rem;font-weight:700;">
                            الدفع الآن عبر محفظة جيب / جوالي (OTP)
                        </button>
                        <a href="{{ route('citizen.applications.operations', $activeRequest->id) }}" class="btn btn-outline">
                            عرض الفاتورة وخيارات السداد الأخرى
                        </a>
                    </div>
                @else
                    <div style="padding:1rem;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;color:#166534;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem;">
                        <strong>✓ تم سداد رسوم التجديد بنجاح وتوثيق الإيصال الإلكتروني.</strong>
                        <a href="{{ route('citizen.applications.payment-receipt.pdf', $activeRequest->id) }}" class="btn btn-outline">تحميل إيصال الدفع PDF</a>
                    </div>
                @endif
            @endif

            <div class="lr-panel-footer">
                <button type="button" class="btn btn-outline" data-lr-prev>→ السابق: المدة والرسوم</button>
                <button type="button" class="btn btn-primary" data-lr-next>التالي: المراجعة وتأكيد الطلب ←</button>
            </div>
        </section>

        {{-- ================= المرحلة 6: المراجعة النهائية وتأكيد الطلب وإرساله للاعتماد ================= --}}
        <section class="card ops-card" data-lr-panel="6" @if($currentStep !== 6) hidden @endif style="padding:1.5rem;">
            <div class="lr-panel-head">
                <h2 style="margin:0;font-size:1.15rem;">المرحلة 6 من 7: المراجعة النهائية وتأكيد الطلب</h2>
                <span style="font-size:.82rem;color:#64748b;">إرسال الطلب رسميًا للاعتماد وإصدار الرخصة</span>
            </div>

            @if($activeRequest)
                <div style="background:#f8fafc;border:1px solid #cbd5e1;border-radius:10px;padding:1.1rem;margin-bottom:1.1rem;line-height:1.9;font-size:.9rem;">
                    <div>صاحب الرخصة: <strong>{{ $holder['profile']['name_ar'] ?? $citizen->name }}</strong></div>
                    <div>الرخصة الحالية: <strong style="font-family:monospace;"><bdi>{{ data_get($activeRequest->request_data, 'license_number') }}</bdi></strong> — فئة <strong>{{ data_get($activeRequest->request_data, 'license_class') }}</strong></div>
                    <div>مدة التجديد: <strong>{{ data_get($activeRequest->request_data, 'renewal_years', 5) }} سنوات</strong></div>
                    <div>الرسوم المسددة: <strong style="color:#166534;">{{ $activeRequest->service_fee }} {{ $activeRequest->service_currency }} (مدفوع ✓)</strong></div>
                    <div>المخالفات المرورية: <strong style="color:#166534;">مسددة بالكامل ✓</strong> | الفحص الطبي الإلكتروني: <strong style="color:#166534;">معتمد ولائق ✓</strong></div>
                </div>

                @if(! $confirmed)
                    <form method="POST" action="{{ route('citizen.license-renewal.confirm', $activeRequest->id) }}">
                        @csrf
                        <label style="display:flex;align-items:center;gap:.5rem;margin-bottom:1rem;font-size:.9rem;cursor:pointer;">
                            <input type="checkbox" required>
                            <span>أقرّ بصحة بيانات الطلب وأوافق على إرسال طلب تجديد رخصة القيادة للاعتماد والإصدار.</span>
                        </label>
                        <div class="lr-panel-footer">
                            <button type="button" class="btn btn-outline" data-lr-prev>→ السابق: السداد</button>
                            <button type="submit" class="btn btn-primary" style="font-weight:700;padding:.65rem 1.4rem;">
                                تأكيد الطلب وإرساله للاعتماد ←
                            </button>
                        </div>
                    </form>
                @else
                    <div style="padding:1rem;background:#e0f2fe;border:1px solid #7dd3fc;border-radius:8px;color:#0369a1;font-weight:600;">
                        ✓ تم تأكيد الطلب وإرساله للاعتماد بنجاح.
                    </div>
                    <div class="lr-panel-footer">
                        <button type="button" class="btn btn-outline" data-lr-prev>→ السابق: السداد</button>
                        <button type="button" class="btn btn-primary" data-lr-next>التالي: المتابعة والإصدار ←</button>
                    </div>
                @endif
            @endif
        </section>

        {{-- ================= المرحلة 7: متابعة حالة الطلب والإشعارات والإصدار والاستلام ================= --}}
        <section class="card ops-card" data-lr-panel="7" @if($currentStep !== 7) hidden @endif style="padding:1.5rem;">
            <div class="lr-panel-head">
                <h2 style="margin:0;font-size:1.15rem;">المرحلة 7 من 7: المتابعة والإشعارات وإصدار الرخصة المجددة</h2>
                <a href="{{ route('citizen.notifications.index') }}" class="btn btn-outline" style="font-size:.82rem;">عرض الإشعارات</a>
            </div>

            @if($recentRequests->isNotEmpty())
                <div style="overflow-x:auto;">
                    <table class="table" style="width:100%;font-size:.88rem;border-collapse:collapse;">
                        <thead>
                            <tr style="border-bottom:2px solid #e2e8f0;text-align:right;">
                                <th style="padding:.65rem;">مرجع الطلب</th>
                                <th style="padding:.65rem;">المدة</th>
                                <th style="padding:.65rem;">الرسوم</th>
                                <th style="padding:.65rem;">حالة السداد</th>
                                <th style="padding:.65rem;">حالة الطلب</th>
                                <th style="padding:.65rem;">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentRequests as $rr)
                                <tr style="border-bottom:1px solid #f1f5f9;">
                                    <td style="padding:.65rem;font-family:monospace;font-weight:600;"><bdi>{{ $rr->reference }}</bdi></td>
                                    <td style="padding:.65rem;">{{ data_get($rr->request_data, 'renewal_years', 5) }} سنوات</td>
                                    <td style="padding:.65rem;">{{ $rr->service_fee }} {{ $rr->service_currency }}</td>
                                    <td style="padding:.65rem;">{{ $rr->charge?->statusLabel() ?? '—' }}</td>
                                    <td style="padding:.65rem;font-weight:700;">{{ $rr->statusLabel() }}</td>
                                    <td style="padding:.65rem;display:flex;gap:.4rem;flex-wrap:wrap;">
                                        <a href="{{ route('citizen.tracking.show', $rr->id) }}" class="btn btn-outline" style="padding:.25rem .6rem;font-size:.8rem;">متابعة الطلب</a>
                                        @if($rr->charge?->status === 'paid')
                                            <a href="{{ route('citizen.applications.payment-receipt.pdf', $rr->id) }}" class="btn btn-outline" style="padding:.25rem .6rem;font-size:.8rem;">إيصال الدفع</a>
                                        @endif
                                        @if($rr->issuedDocument)
                                            <a href="{{ route('citizen.documents.show', $rr->issuedDocument->id) }}" class="btn btn-primary" style="padding:.25rem .6rem;font-size:.8rem;">الرخصة المجددة (QR)</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p style="color:#64748b;">لا توجد طلبات تجديد مسجلة بعد.</p>
            @endif

            <div class="lr-panel-footer">
                <button type="button" class="btn btn-outline" data-lr-prev>→ السابق: مراجعة وتأكيد الطلب</button>
                <a href="{{ route('citizen.dashboard') }}" class="btn btn-outline">العودة إلى لوحة المواطن</a>
            </div>
        </section>
    </div>
</section>
@endsection
