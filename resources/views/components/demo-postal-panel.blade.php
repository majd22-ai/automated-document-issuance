@php
    $receipt = session('demoPostalReceipt');
    $requestedInvoice = request()->query('invoice', '');
@endphp
<section data-ops-view="citizen-postal" hidden>
    <h3>مكتب البريد التجريبي</h3>
    <div class="card ops-card">
        <div data-postal-receipt @if(!$receipt) hidden @endif>
            <h4 tabindex="-1" data-postal-receipt-title>تم دفع الرسوم بنجاح</h4>
            <p>سند الدفع التجريبي</p>
            <dl>
                <dt>رقم السند</dt><dd><bdi data-postal-field="receipt_reference">{{ $receipt['receipt_reference'] ?? '' }}</bdi></dd>
                <dt>رقم الفاتورة</dt><dd><bdi data-postal-field="invoice_number">{{ $receipt['invoice_number'] ?? '' }}</bdi></dd>
                <dt>المبلغ المدفوع</dt><dd><bdi data-postal-field="total">{{ $receipt ? $receipt['amount'].' '.$receipt['currency'] : '' }}</bdi></dd>
                <dt>وقت السداد</dt><dd><bdi data-postal-field="paid_at">{{ $receipt['paid_at'] ?? '' }}</bdi></dd>
            </dl>
        </div>
        <form method="POST" action="{{ route('citizen.demo-postal.pay', [], false) }}" data-postal-form @if($receipt) hidden @endif>
            @csrf
            <p>أدخل رقم الدفع الموجود في إشعار القبول واضغط «دفع تجريبي».</p>
            <input type="hidden" name="operation_token" value="{{ \Illuminate\Support\Str::uuid() }}">
            <label for="demo-invoice">رقم الدفع</label>
            <input class="form-control" id="demo-invoice" name="invoice" value="{{ old('invoice', is_string($requestedInvoice) ? mb_substr($requestedInvoice, 0, 50) : '') }}" dir="ltr" maxlength="50" required>
            <p data-postal-status role="status">@error('invoice'){{ $message }}@enderror</p>
            <button type="submit" class="btn btn-primary">دفع تجريبي</button>
            <a class="btn btn-outline" href="{{ route('citizen.applications.index') }}">طلباتي</a>
        </form>
    </div>
</section>
