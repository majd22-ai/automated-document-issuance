<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['id', 'source', 'title', 'label', 'side' => false, 'thumbnail' => false]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['id', 'source', 'title', 'label', 'side' => false, 'thumbnail' => false]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php if($thumbnail): ?>
    <img class="review-image-thumbnail" src="<?php echo e($source); ?>" alt="<?php echo e($title); ?>">
<?php endif; ?>
<button type="button" class="btn btn-outline" aria-haspopup="dialog" aria-controls="<?php echo e($id); ?>"
        onclick="document.getElementById(this.getAttribute('aria-controls')).showModal()"><?php echo e($label); ?></button>
<dialog id="<?php echo e($id); ?>" class="review-image-dialog<?php echo e($side ? ' review-image-dialog-right' : ''); ?>" aria-labelledby="<?php echo e($id); ?>-title">
    <header class="review-image-dialog-header">
        <h3 id="<?php echo e($id); ?>-title"><?php echo e($title); ?></h3>
        <form method="dialog"><button class="btn btn-outline" autofocus>إغلاق</button></form>
    </header>
    <img src="<?php echo e($source); ?>" alt="<?php echo e($title); ?>" loading="lazy">
</dialog>
<?php /**PATH C:\Users\w3h333\e-issuance\resources\views/components/review-image-dialog.blade.php ENDPATH**/ ?>