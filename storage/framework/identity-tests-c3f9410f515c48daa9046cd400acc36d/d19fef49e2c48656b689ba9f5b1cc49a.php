<div class="card" style="padding:1.5rem;margin-top:1rem;overflow-x:auto;">
  <h2>نتيجة التحقق من المتطلبات</h2>
  <p role="status"><?php echo e($requirementsResult['eligible'] ? 'يمكن المتابعة وفق المتطلبات المسجلة وقت الفحص.' : 'لا يمكن المتابعة حتى استيفاء المتطلبات الإلزامية أدناه.'); ?></p>
  <p>هذه نتيجة وقتية يعاد فحصها عند الإرسال أو القبول؛ لا تمثل اعتمادًا حكوميًا أو إصدار وثيقة.</p>
  <table class="table" style="width:100%;text-align:start;">
    <thead><tr><th>المتطلب</th><th>النتيجة</th><th>التوضيح</th><th>جهة الاستكمال</th></tr></thead>
    <tbody>
      <?php $__currentLoopData = $requirementsResult['checks']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $check): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <tr>
          <td><?php echo e($check['label']); ?></td><td><?php echo e($check['state_label']); ?></td><td><?php echo e($check['message']); ?>

            <?php $__currentLoopData = ['uploaded' => 'مرفوع', 'type_matches' => 'النوع مناسب', 'verified' => 'تم التحقق من المراجعة']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $flag => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <?php if(array_key_exists($flag, $check['details'] ?? [])): ?><br><small><?php echo e($label); ?>: <?php echo e($check['details'][$flag] === null ? 'تعذّر التحقق' : ($check['details'][$flag] ? 'نعم' : 'لا')); ?></small><?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php if(isset($check['details']['validity'])): ?><br><small>صلاحية السجل: <?php echo e(['expired' => 'منتهية', 'current' => 'سارية زمنيًا', 'incomplete' => 'بيانات غير مكتملة', 'invalid_dates' => 'تواريخ غير متسقة'][$check['details']['validity']] ?? 'تعذّر التحقق'); ?></small><?php endif; ?>
          </td><td><?php echo e(['citizen' => 'المواطن', 'staff' => 'الموظف المختص', 'external' => 'مصدر معتمد / الجهة المختصة'][$check['actor']] ?? 'الجهة المختصة'); ?></td>
        </tr>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </tbody>
  </table>
  <p><small>وقت الفحص: <?php echo e($requirementsResult['checked_at']); ?></small></p>
</div>
<?php /**PATH C:\Users\w3h333\e-issuance\resources\views/components/requirements-result.blade.php ENDPATH**/ ?>