<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('viewVerification',$application)): ?>
<?php
  $verificationStates=[];$invalidIntegrationRules=false;
  try {foreach(\App\Services\Integrations\IntegrationRules::KINDS as $kind=>$label){$state=app(\App\Services\Integrations\IntegrationManager::class)->status($application,$kind);if($state['provider']){$verificationStates[]=$state;}}}catch(\Illuminate\Validation\ValidationException){$invalidIntegrationRules=true;}
?>
<?php if($verificationStates || $invalidIntegrationRules): ?><section><h2>التحقق من المصادر الخارجية</h2><?php if($invalidIntegrationRules): ?><p>قواعد التحقق تحتاج مراجعة الإدارة.</p><?php endif; ?>
<?php $__currentLoopData = $verificationStates; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $state): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><p><strong><?php echo e($state['label']); ?></strong>: <?php echo e($state['message']); ?> — المصدر: <?php echo e($state['provider']); ?> — آخر محاولة: <?php echo e($state['attempted_at']?->format('Y-m-d H:i')??'لم تنفذ'); ?></p><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></section><?php endif; ?>
<?php endif; ?>
<?php /**PATH C:\Users\w3h333\e-issuance\resources\views/components/integration-status.blade.php ENDPATH**/ ?>