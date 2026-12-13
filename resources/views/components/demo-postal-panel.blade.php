@php
    $receipt = session('demoPostalReceipt');
    $requestedInvoice = request()->query('invoice', '');
    $errors = $errors ?? new \Illuminate\Support\MessageBag;
@endphp
<section data-ops-view="citizen-postal" hidden>
    <h3>مكتب البريد التجريبي</h3>
    <div class="card ops-card">
        {{-- Success State --}}
        <div data-postal-receipt @if(!$receipt) hidden @endif class="postal-state postal-state--success">
            <div class="postal-state-icon" aria-hidden="true">✅</div>
            <h4 tabindex="-1" data-postal-receipt-title>تم دفع الرسوم بنجاح</h4>
            <p class="postal-state-description">سند الدفع التجريبي</p>
            <dl class="postal-receipt-details">
                <dt>رقم السند</dt><dd><bdi data-postal-field="receipt_reference">{{ $receipt['receipt_reference'] ?? '' }}</bdi></dd>
                <dt>رقم الفاتورة</dt><dd><bdi data-postal-field="invoice_number">{{ $receipt['invoice_number'] ?? '' }}</bdi></dd>
                <dt>المبلغ المدفوع</dt><dd><bdi data-postal-field="total">{{ $receipt ? $receipt['amount'].' '.$receipt['currency'] : '' }}</bdi></dd>
                <dt>وقت السداد</dt><dd><bdi data-postal-field="paid_at">{{ $receipt['paid_at'] ?? '' }}</bdi></dd>
            </dl>
            <div class="postal-state-actions">
                <a class="btn btn-outline" href="{{ route('citizen.applications.index') }}">طلباتي</a>
            </div>
        </div>

        {{-- Form State (Empty / Error / Loading) --}}
        <form method="POST" action="{{ route('citizen.demo-postal.pay', [], false) }}" data-postal-form @if($receipt) hidden @endif class="postal-form">
            @csrf
            <input type="hidden" name="operation_token" value="{{ \Illuminate\Support\Str::uuid() }}">

            {{-- Empty State / Initial --}}
            <div class="postal-form-state postal-form-state--empty" @if($errors->has('invoice') || old('invoice')) hidden @endif>
                <div class="postal-form-icon" aria-hidden="true">📮</div>
                <p class="postal-form-description">أدخل رقم الدفع الموجود في إشعار القبول واضغط «دفع تجريبي».</p>
            </div>

            {{-- Error State --}}
            <div class="postal-form-state postal-form-state--error" @if(!$errors->has('invoice')) hidden @endif role="alert">
                <div class="postal-form-icon" aria-hidden="true">⚠️</div>
                <p class="postal-form-error-message">{{ $errors->first('invoice') }}</p>
                <p class="postal-form-hint">تأكد من رقم الدفع وحاول مجددًا.</p>
            </div>

            {{-- Loading State --}}
            <div class="postal-form-state postal-form-state--loading" hidden role="status" aria-live="polite">
                <div class="postal-loading-spinner" aria-hidden="true"></div>
                <p>جاري التحقق من الدفع...</p>
            </div>

            {{-- Input --}}
            <input type="hidden" name="operation_token" value="{{ \Illuminate\Support\Str::uuid() }}">
            <div class="form-group">
                <label for="demo-invoice" class="form-label">رقم الدفع</label>
                <input class="form-control" id="demo-invoice" name="invoice" value="{{ old('invoice', is_string($requestedInvoice) ? mb_substr($requestedInvoice, 0, 50) : '') }}" dir="ltr" maxlength="50" required autocomplete="off" aria-describedby="invoice-hint invoice-error">
                <p id="invoice-hint" class="form-hint">رقم الدفع الموجود في إشعار القبول</p>
                <p id="invoice-error" class="form-error" role="alert" @if(!$errors->has('invoice')) hidden @endif>{{ $errors->first('invoice') }}</p>
            </div>

            <div class="postal-form-actions">
                <button type="submit" class="btn btn-primary postal-submit-btn">
                    <span class="btn-text">دفع تجريبي</span>
                    <span class="btn-loading" hidden aria-hidden="true">
                        <span class="btn-spinner" aria-hidden="true"></span>
                        جاري المعالجة...
                    </span>
                </button>
                <a class="btn btn-outline" href="{{ route('citizen.applications.index') }}">طلباتي</a>
            </div>
        </form>
    </div>
</section>

@push('scripts')
<script>
(() => {
    const form = document.querySelector('[data-postal-form]');
    const submitBtn = form?.querySelector('.postal-submit-btn');
    const btnText = submitBtn?.querySelector('.btn-text');
    const btnLoading = submitBtn?.querySelector('.btn-loading');
    const btnSpinner = submitBtn?.querySelector('.btn-spinner');
    const states = {
        empty: form?.querySelector('.postal-form-state--empty'),
        error: form?.querySelector('.postal-form-state--error'),
        loading: form?.querySelector('.postal-form-state--loading'),
    };
    const input = document.getElementById('demo-invoice');
    const errorEl = document.getElementById('invoice-error');

    if (!form) return;

    function showState(state) {
        Object.values(states).forEach(el => el?.hidden = true);
        states[state]?.hidden = false;
    }

    function setSubmitting(isSubmitting) {
        if (submitBtn) {
            submitBtn.disabled = isSubmitting;
            btnText?.hidden = isSubmitting;
            btnLoading?.hidden = !isSubmitting;
        }
        showState(isSubmitting ? 'loading' : 'empty');
    }

    // Show error state if there's a server-side error
    if (errorEl && errorEl.textContent.trim()) {
        showState('error');
        input?.focus();
    }

    form.addEventListener('submit', async (e) => {
        // Don't prevent default - let the form submit normally
        // But show loading state immediately
        setSubmitting(true);
    });

    // Reset to empty state when user starts typing
    input?.addEventListener('input', () => {
        if (errorEl) errorEl.hidden = true;
        if (states.error && !states.error.hidden) {
            showState('empty');
        }
    });

    // Handle page restore (back/forward cache)
    window.addEventListener('pageshow', (e) => {
        if (e.persisted) {
            setSubmitting(false);
        }
    });
})();
</script>
@endpush
