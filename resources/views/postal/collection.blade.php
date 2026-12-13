@extends('postal.layout')
@section('title','تحصيل فاتورة الهوية التجريبية')
@section('content')
<h2>البحث عن فاتورة</h2>
@if(session('status'))
    <p class="alert alert-success" role="status">{{ session('status') }}</p>
@endif

<form method="GET" action="{{ route('postal.collections.show') }}" class="postal-search-form">
    <div class="form-group">
        <label for="invoice-search" class="form-label">رقم الفاتورة</label>
        <input class="form-control" id="invoice-search" name="invoice" maxlength="50" value="{{ request('invoice') }}" required aria-describedby="invoice-search-hint @error('invoice') invoice-search-error @enderror" @error('invoice') aria-invalid="true" @enderror>
        <p id="invoice-search-hint" class="form-hint">أدخل رقم الفاتورة من إشعار القبول</p>
        @error('invoice')
            <p id="invoice-search-error" class="text-danger">{{ $message }}</p>
        @enderror
    </div>
    <button type="submit" class="btn btn-primary" style="min-height:44px;">بحث / التحقق من السند</button>
</form>

@if($charge)
<section class="postal-card">
    <h2>الفاتورة <bdi>{{ $charge->invoice_number }}</bdi></h2>
    <dl class="postal-receipt-details">
        <dt>قيمة ثابتة</dt><dd>{{ $charge->amount }} {{ $charge->currency }}</dd>
        <dt>الحالة</dt><dd>{{ $charge->statusLabel() }}</dd>
    </dl>
    @if($receipt)
        <div class="postal-state postal-state--success">
            <div class="postal-state-icon" aria-hidden="true">✅</div>
            <h3 class="postal-state-title">تم السداد</h3>
            <p class="postal-state-description">السند: <bdi>{{ $receipt->receipt_reference }}</bdi> — {{ $receipt->collected_at->format('Y-m-d H:i') }}</p>
            <p class="postal-state-description">تم السداد؛ لا تستلم النقد مرة أخرى.</p>
        </div>
    @elseif($charge->status==='due' && $charge->application->status==='accepted')
        <form method="dialog" data-collection-action="{{ route('postal.collections.store') }}" id="postal-collection-form">
            @csrf
            <input type="hidden" name="invoice" value="{{ $charge->invoice_number }}">
            <input type="hidden" name="operation_token" value="{{ \Illuminate\Support\Str::uuid() }}">
            <div class="form-group">
                <label class="form-label">
                    <input type="checkbox" name="cash_received" value="1" required
                        @error('cash_received') aria-invalid="true" aria-describedby="postal-cash-error" @enderror>
                    <span>استلمت القيمة نقدًا وأؤكد التحصيل مرة واحدة</span>
                </label>
                @error('cash_received')
                    <p id="postal-cash-error" class="text-danger">{{ $message }}</p>
                @enderror
            </div>
            @error('operation_token')
                <p id="postal-token-error" class="text-danger">{{ $message }} ابحث عن الفاتورة مجددًا للتحقق من السند.</p>
            @enderror
            <button type="submit" class="btn btn-primary" style="min-height:44px;" disabled
                @error('operation_token') aria-describedby="postal-token-error" @enderror>تأكيد التحصيل وإصدار السند</button>
            <p data-postal-submit-status role="status">التحصيل غير متاح ما لم تُحمّل نافذة التأكيد. تحقّق من تفعيل JavaScript وأعد تحميل الصفحة.</p>
            <a href="{{ route('postal.collections.show', ['invoice' => $charge->invoice_number]) }}" data-postal-verify hidden>تحقّق من السند</a>
        </form>
        @include('components.confirm-dialog', [
            'id' => 'postal-cash-confirmation',
            'title' => 'تأكيد تحصيل الفاتورة',
            'message' => 'هل استلمت قيمة الفاتورة نقدًا وتريد إصدار السند؟',
            'confirmText' => 'تأكيد التحصيل',
            'confirmVariant' => 'primary',
        ])

        @push('scripts')
        <script>
        (() => {
            const form = document.getElementById('postal-collection-form');
            const button = form.querySelector('button[type="submit"]');
            const status = form.querySelector('[data-postal-submit-status]');
            const verifyLink = form.querySelector('[data-postal-verify]');
            const dialog = document.getElementById('postal-cash-confirmation');
            const confirmCollection = window['confirm_postal-cash-confirmation'];
            const collectionAction = form.dataset.collectionAction;
            if (!button || !status || !verifyLink || !collectionAction || typeof dialog?.showModal !== 'function'
                || typeof confirmCollection !== 'function') return;

            const originalLabel = button.textContent;
            let state = 'idle';

            function reset() {
                state = 'idle';
                button.disabled = false;
                button.textContent = originalLabel;
                status.textContent = '';
                verifyLink.hidden = true;
            }

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (state !== 'idle') return;
                state = 'confirming';

                try {
                    const confirmed = await confirmCollection(undefined, {
                        opener: event.submitter ?? document.activeElement,
                    });
                    if (confirmed !== true || !form.reportValidity()) {
                        reset();
                        return;
                    }

                    state = 'submitting';
                    button.disabled = true;
                    button.textContent = 'جارٍ إصدار السند…';
                    status.textContent = 'جارٍ إرسال التحصيل. انتظر ظهور نتيجة العملية.';
                    verifyLink.hidden = false;
                    // Only arm the POST for this confirmed native submission.
                    try {
                        form.setAttribute('action', collectionAction);
                        form.method = 'post';
                        HTMLFormElement.prototype.submit.call(form);
                    } finally {
                        form.method = 'dialog';
                        form.removeAttribute('action');
                    }
                } catch (error) {
                    reset();
                    status.textContent = 'تعذّر إرسال التحصيل. تحقق من الفاتورة قبل إعادة المحاولة.';
                }
            });

            window.addEventListener('pageshow', (event) => {
                if (!event.persisted || state !== 'submitting') return;
                button.textContent = originalLabel;
                status.textContent = 'نتيجة محاولة التحصيل غير معروفة. تحقّق من السند قبل إعادة المحاولة';
                verifyLink.hidden = false;
            });

            reset();
        })();
        </script>
        @endpush
    @else
        <div class="postal-state postal-state--warning">
            <div class="postal-state-icon" aria-hidden="true">⚠️</div>
            <h3 class="postal-state-title">الفاتورة غير متاحة للتحصيل</h3>
            <p class="postal-state-description">حالة الفاتورة لا تسمح بالتحصيل حالياً.</p>
        </div>
    @endif
</section>
@elseif(request('invoice'))
<div class="postal-state postal-state--error" role="alert">
    <div class="postal-state-icon" aria-hidden="true">⚠️</div>
    <h3 class="postal-state-title">لم تُعثر على فاتورة متاحة بهذا الرقم</h3>
    <p class="postal-state-description">تحقق من رقم الفاتورة وتأكد من صحة إدخاله.</p>
    <a href="{{ route('postal.collections.show') }}" class="btn btn-outline">إعادة البحث</a>
</div>
@else
<div class="postal-state postal-state--empty">
    <div class="postal-state-icon" aria-hidden="true">🔍</div>
    <h3 class="postal-state-title">أدخل رقم الفاتورة للبحث</h3>
    <p class="postal-state-description">استخدم رقم الفاتورة من إشعار القبول للبحث عن السند أو تسجيل التحصيل.</p>
</div>
@endif

<p><a href="{{ route('postal.home') }}">العودة إلى بوابة البريد</a></p>
@endsection
