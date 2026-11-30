<div class="card" style="padding:1.5rem;">
  <h2>البيانات الأساسية للمواطن</h2>
  <p>بيانات الحساب المسجلة في المنصة؛ لا تمثل تحققًا مستقلًا من السجل المدني.</p>
  <?php if(session('citizen_data_error')): ?>
    <div class="alert alert-danger" role="alert"><?php echo e(session('citizen_data_error')); ?></div>
  <?php endif; ?>
  <?php if($missing): ?>
    <div class="alert alert-danger" role="alert">بياناتك غير مكتملة. الحقول المطلوبة: <?php echo e(implode('، ', $missing)); ?>. راجع الجهة المختصة لتصحيح البيانات.</div>
  <?php else: ?>
    <p role="status">الحقول الأساسية المطلوبة مكتملة.</p>
  <?php endif; ?>
  <dl>
    <?php if($citizen->registration_status !== null): ?>
    <dt>معرّف الحساب الداخلي (ليس رقم هوية)</dt><dd><?php echo e($citizen->id); ?></dd>
    <dt>حالة التسجيل</dt><dd><?php echo e($citizen->accountStatusLabel()); ?></dd>
    <?php endif; ?>
    <dt>الاسم الكامل</dt><dd><?php echo e(filled($citizen->name) ? $citizen->name : 'غير مسجل'); ?></dd>
    <dt>الرقم الوطني</dt><dd><?php echo e(filled($citizen->nationalIdentity()) ? $citizen->nationalIdentity() : 'غير مسجل'); ?></dd>
    <dt>البريد الإلكتروني</dt><dd><?php echo e(filled($citizen->email) ? $citizen->email : 'غير مسجل'); ?></dd>
    <dt>رقم الهاتف</dt><dd><?php echo e($citizen->phone ?? 'غير مسجل (اختياري)'); ?></dd>
  </dl>
</div>
<?php /**PATH C:\Users\w3h333\e-issuance\resources\views/components/citizen-details.blade.php ENDPATH**/ ?>