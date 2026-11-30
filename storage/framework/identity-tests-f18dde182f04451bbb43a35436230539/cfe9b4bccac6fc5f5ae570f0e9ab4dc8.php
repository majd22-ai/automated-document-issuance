<?php $__empty_1 = true; $__currentLoopData = $attachments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $attachment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
  <article class="card mb-3" style="padding:1rem">
    <h3><?php echo e($attachment->document_name); ?></h3>
    <p><?php echo e($attachment->display_name); ?> — <?php echo e(number_format($attachment->size / 1024, 1)); ?> كيلوبايت — <?php echo e($attachment->mime_type); ?></p>
    <p>الحالة: <?php echo e($attachment->statusLabel()); ?> — تاريخ الرفع: <?php echo e($attachment->created_at?->format('Y-m-d H:i')); ?></p>
    <?php if($attachment->public_reason): ?><p>ملاحظة المراجعة: <?php echo e($attachment->public_reason); ?></p><?php endif; ?>
    <?php if(str_starts_with($attachment->mime_type, 'image/')): ?>
      <img src="<?php echo e(route('attachments.preview', $attachment)); ?>" alt="معاينة <?php echo e($attachment->document_name); ?>" loading="lazy" style="display:block;max-width:100%;width:180px;max-height:180px;object-fit:contain;margin-block:1rem">
    <?php endif; ?>
    <a class="btn btn-outline" href="<?php echo e(route('attachments.download', $attachment)); ?>">تنزيل الملف</a>
  </article>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
  <p>لا توجد مرفقات محفوظة لهذا السياق حتى الآن.</p>
<?php endif; ?>
<?php /**PATH C:\Users\w3h333\e-issuance\resources\views/components/attachment-list.blade.php ENDPATH**/ ?>