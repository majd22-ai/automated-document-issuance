<?php $__env->startPush('scripts'); ?>
<?php if (! $__env->hasRenderedOnce('b300ccff-deaf-491c-8532-378dd85eabfc')): $__env->markAsRenderedOnce('b300ccff-deaf-491c-8532-378dd85eabfc'); ?>
<script src="<?php echo e(asset('js/mobile-attestation-simulator.js')); ?>?v=<?php echo e(filemtime(public_path('js/mobile-attestation-simulator.js'))); ?>" defer></script>
<?php endif; ?>
<?php $__env->stopPush(); ?>
<section data-ops-view="attestations" data-attestation-simulator data-feed-url="<?php echo e(route('simulation.identity-attestations.feed', [], false)); ?>" data-csrf="<?php echo e(csrf_token()); ?>" hidden>
        <h3>محاكاة إشعارات الجوال</h3>
        <p class="attestation-warning">بيئة تجريبية: هذه المصادقة محاكاة داخل النظام وليست اعتمادًا رسميًا</p>
        <p data-attestation-feed-status role="status">جارٍ تحميل الإشعارات…</p>
        <ul class="attestation-notifications" data-attestation-notifications></ul>
        <a href="<?php echo e(route('simulation.identity-attestations.index')); ?>" target="_blank" rel="noopener noreferrer">جميع طلبات المصادقة ومراجعة الشاهدين</a>
</section>
<?php /**PATH C:\Users\w3h333\e-issuance\resources\views/components/mobile-attestation-simulator.blade.php ENDPATH**/ ?>