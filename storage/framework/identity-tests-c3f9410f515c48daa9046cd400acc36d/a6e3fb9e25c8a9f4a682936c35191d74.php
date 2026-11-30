<?php
    $receipt = session('demoPostalReceipt');
    $requestedInvoice = request()->query('invoice', '');
?>
<section data-ops-view="citizen-postal" hidden>
    <h3>مكتب البريد التجريبي</h3>
    <div class="card ops-card">
        <div data-postal-receipt <?php if(!$receipt): ?> hidden <?php endif; ?>>
            <h4 tabindex="-1" data-postal-receipt-title>تم دفع الرسوم بنجاح</h4>
            <p>سند الدفع التجريبي</p>
            <dl>
                <dt>رقم السند</dt><dd><bdi data-postal-field="receipt_reference"><?php echo e($receipt['receipt_reference'] ?? ''); ?></bdi></dd>
                <dt>رقم الفاتورة</dt><dd><bdi data-postal-field="invoice_number"><?php echo e($receipt['invoice_number'] ?? ''); ?></bdi></dd>
                <dt>المبلغ المدفوع</dt><dd><bdi data-postal-field="total"><?php echo e($receipt ? $receipt['amount'].' '.$receipt['currency'] : ''); ?></bdi></dd>
                <dt>وقت السداد</dt><dd><bdi data-postal-field="paid_at"><?php echo e($receipt['paid_at'] ?? ''); ?></bdi></dd>
            </dl>
        </div>
        <form method="POST" action="<?php echo e(route('citizen.demo-postal.pay', [], false)); ?>" data-postal-form <?php if($receipt): ?> hidden <?php endif; ?>>
            <?php echo csrf_field(); ?>
            <p>أدخل رقم الدفع الموجود في إشعار القبول واضغط «دفع تجريبي».</p>
            <input type="hidden" name="operation_token" value="<?php echo e(\Illuminate\Support\Str::uuid()); ?>">
            <label for="demo-invoice">رقم الدفع</label>
            <input class="form-control" id="demo-invoice" name="invoice" value="<?php echo e(old('invoice', is_string($requestedInvoice) ? mb_substr($requestedInvoice, 0, 50) : '')); ?>" dir="ltr" maxlength="50" required>
            <p data-postal-status role="status"><?php $__errorArgs = ['invoice'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><?php echo e($message); ?><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></p>
            <button type="submit" class="btn btn-primary">دفع تجريبي</button>
            <a class="btn btn-outline" href="<?php echo e(route('citizen.applications.index')); ?>">طلباتي</a>
        </form>
    </div>
</section>
<?php /**PATH C:\Users\w3h333\e-issuance\resources\views/components/demo-postal-panel.blade.php ENDPATH**/ ?>