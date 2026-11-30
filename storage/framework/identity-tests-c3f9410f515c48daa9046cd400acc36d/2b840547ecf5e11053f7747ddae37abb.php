<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['src', 'alt' => '', 'sizes' => '100vw', 'priority' => 'auto', 'loading' => 'eager']));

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

foreach (array_filter((['src', 'alt' => '', 'sizes' => '100vw', 'priority' => 'auto', 'loading' => 'eager']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php
  $image = \App\Support\ResponsiveImages::image($src);
  $webp = \App\Support\ResponsiveImages::srcset($src);
  $avif = \App\Support\ResponsiveImages::srcset($src, 'avif');
?>
<?php if($avif): ?><picture style="display:contents"><source type="image/avif" srcset="<?php echo e($avif); ?>" sizes="<?php echo e($sizes); ?>"><?php endif; ?>
<img src="<?php echo e(asset($src)); ?>" <?php if($webp): ?>srcset="<?php echo e($webp); ?>" sizes="<?php echo e($sizes); ?>"<?php endif; ?> alt="<?php echo e($alt); ?>" width="<?php echo e($attributes->get('width', $image['width'] ?? null)); ?>" height="<?php echo e($attributes->get('height', $image['height'] ?? null)); ?>" loading="<?php echo e($loading); ?>" fetchpriority="<?php echo e($priority); ?>" <?php echo e($attributes->except(['width', 'height'])); ?>>
<?php if($avif): ?></picture><?php endif; ?>
<?php /**PATH C:\Users\w3h333\e-issuance\resources\views/components/responsive-image.blade.php ENDPATH**/ ?>