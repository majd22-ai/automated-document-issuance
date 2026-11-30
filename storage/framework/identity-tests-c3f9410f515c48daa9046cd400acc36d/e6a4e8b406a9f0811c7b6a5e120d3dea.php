<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['title', 'description', 'roleLabel']));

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

foreach (array_filter((['title', 'description', 'roleLabel']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<header class="ops-page-head workspace-heading" data-workspace-heading>
    <span class="ops-role"><?php echo e($roleLabel); ?></span>
    <h1><?php echo e($title); ?></h1>
    <p><?php echo e($description); ?></p>
    <div class="ops-toolbar" aria-label="روابط الحساب">
        <?php if(auth()->user()->role !== 'admin'): ?>
        <a class="btn btn-outline" href="<?php echo e(route(auth()->user()->role.'.notifications.index')); ?>">الإشعارات <span class="ops-status"><?php echo e(auth()->user()->unreadNotifications()->count()); ?> غير مقروءة</span></a>
        <?php endif; ?>
        <a class="btn btn-outline" href="<?php echo e(route('profile.edit')); ?>">الملف الشخصي</a>
    </div>
</header>
<?php /**PATH C:\Users\w3h333\e-issuance\resources\views/components/workspace-heading.blade.php ENDPATH**/ ?>