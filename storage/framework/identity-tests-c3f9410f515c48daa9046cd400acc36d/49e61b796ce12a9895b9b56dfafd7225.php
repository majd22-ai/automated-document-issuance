<dl>
  <dt>الرقم المرجعي</dt><dd><?php echo e($application->reference); ?></dd>
  <dt>الخدمة المسجلة وقت التقديم</dt><dd><?php echo e($application->service_name ?? $application->service_code); ?></dd>
  <dt>نوع الطلب</dt><dd><?php echo e(\App\Models\GovernmentService::OPERATIONS[$application->request_type] ?? 'غير متوفر للسجل السابق'); ?></dd>
  <dt>الحالة</dt><dd><?php echo e($application->statusLabel()); ?></dd>
  <?php if($application->identityCardForm): ?>
  <dt>مرحلة استمارة البطاقة</dt><dd><?php echo e($application->identityCardForm->statusLabel()); ?></dd>
  <dt>خطوة البصمة ومصدرها</dt><dd><?php echo e($application->identityCardForm->fingerprintStatusLabel()); ?></dd>
  <?php if(auth()->user()->role === 'citizen'): ?><dt>المصادقة والبيانات التفصيلية</dt><dd><a href="<?php echo e(route('citizen.identity-card.show', $application->identityCardForm)); ?>">فتح استمارة البطاقة وحالة المصادقة</a></dd><?php endif; ?>
  <?php endif; ?>
  <?php if($application->issuedDocument?->birthCertificate): ?>
    <dt>نموذج شهادة الميلاد</dt><dd><a href="<?php echo e(route(auth()->user()->role === 'employee' ? 'employee.documents.download' : 'citizen.documents.download', $application->issuedDocument->id)); ?>">تنزيل ملف PDF التجريبي</a></dd>
  <?php endif; ?>
  <dt>تاريخ التقديم</dt><dd><?php echo e($application->submitted_at?->format('Y-m-d H:i') ?? $application->created_at?->format('Y-m-d') ?? 'غير متوفر'); ?></dd>
  <?php $__currentLoopData = $application->service_snapshot['application_fields'] ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <dt><?php echo e($field['label']); ?></dt><dd><?php echo e($application->request_data[$field['key']] ?? 'غير مسجل'); ?></dd>
  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  <?php if($application->notes): ?><dt>الملاحظات</dt><dd><?php echo e($application->notes); ?></dd><?php endif; ?>
  <?php if($application->citizen_visible_reason): ?><dt>سبب الاستكمال أو الرفض المسموح بعرضه</dt><dd><?php echo e($application->citizen_visible_reason); ?></dd><?php endif; ?>
</dl>
<?php echo $__env->make('components.review-history', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php echo $__env->make('components.integration-status', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<div dir="rtl" style="display:flex;flex-wrap:wrap;align-items:center;gap:.5rem">
    <?php if($application->government_service_id): ?><a class="btn btn-primary" href="<?php echo e(route((auth()->user()->role==='employee'?'employee':'citizen').'.applications.operations',$application->id)); ?>">المواعيد والفحوصات والرسوم</a><?php endif; ?>
    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('viewVerification',$application)): ?><a class="btn btn-outline" href="<?php echo e(route(auth()->user()->role==='citizen'?'citizen.verifications.show':'employee.verifications.show',$application->id)); ?>">حالة التحقق الإلكتروني ومصدره</a><?php endif; ?>
</div>
<h2>المرفقات المرتبطة بهذا الطلب</h2>
<?php echo $__env->make('components.attachment-list', ['attachments' => $application->attachments], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php if(auth()->user()->role === 'citizen' && $application->government_service_id && $application->service_code !== 'identity-first-issue'): ?><p><a class="btn btn-outline" href="<?php echo e(route('citizen.applications.attachments.index', $application->id)); ?>">عرض وإدارة مرفقات الطلب</a></p><?php endif; ?>
<?php if(auth()->user()->role === 'employee'): ?><p><a href="<?php echo e(route('employee.attachments.index')); ?>">مراجعة المرفقات</a></p><?php endif; ?>
<?php if($application->requirements_result): ?>
  <?php echo $__env->make('components.requirements-result', ['requirementsResult' => $application->requirements_result], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php endif; ?>
<?php if($application->government_service_id): ?>
  <form method="POST" action="<?php echo e(auth()->user()->role === 'citizen' ? route('citizen.applications.requirements.check', $application->id) : route('employee.applications.requirements.check', $application->id)); ?>">
    <?php echo csrf_field(); ?>
    <button type="submit" class="btn btn-outline">إعادة التحقق من المتطلبات الحالية</button>
  </form>
<?php endif; ?>
<?php if($application->service_code === \App\Services\LostCardWorkflow::SERVICE && \App\Services\LostCardWorkflow::enabled()): ?>
    <?php ($loss = \App\Models\LostCardCase::where('application_id', $application->id)->with('police', 'notice')->first()); ?>
    <?php if($loss): ?>
        <section>
            <h3>أدلة الفقد والنشر التجريبية</h3>
            <p>مرجع المتابعة <bdi><?php echo e($loss->reference); ?></bdi> · البطاقة <bdi><?php echo e($loss->card_number); ?></bdi></p>
            <p>بلاغ الشرطة <bdi><?php echo e($loss->police?->reference); ?></bdi> · إعلان النشر <bdi><?php echo e($loss->notice?->reference); ?></bdi></p>
            <p>العدد <?php echo e($loss->notice?->issue_number); ?> · الصفحة <?php echo e($loss->notice?->page_number); ?> · <bdi><?php echo e($loss->notice?->published_on); ?></bdi></p>
            <?php if(app(\App\Services\LostCardWorkflow::class)->canOperate(auth()->user())): ?>
                <a href="<?php echo e(route(auth()->user()->role.'.lost-cards.show', ['case' => $loss, 'tools' => 'lost-cards'])); ?>">فتح ملف البلاغ والنشر</a>
            <?php endif; ?>
        </section>
    <?php endif; ?>
<?php endif; ?>
<?php /**PATH C:\Users\w3h333\e-issuance\resources\views/components/request-details.blade.php ENDPATH**/ ?>