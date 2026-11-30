<?php
    $initialTasks = app(\App\Services\Identity\InitialIdentityReview::class)->tasks($application->identityCardForm);
    $identityForm = $application->identityCardForm;
?>
<section aria-label="المراجعة الأولية لمعاملة الهوية">
<h2>ملف معاملة الهوية — المراجعة الأولية</h2>
<?php if($identityForm->isRenewal()): ?><p>ابدأ باستلام طلب التجديد، ثم راجع الصورة الحديثة وصورة البطاقة السابقة مقابل السجل. القبول المبدئي يتطلب إكمال المهمتين.</p><?php else: ?><p>ابدأ باستلام الطلب، ثم راجع الصورة الشخصية وبيانات الشاهدين. القبول المبدئي متاح بعد اكتمال المهام الثلاث.</p><?php endif; ?>
<?php if($application->status === 'submitted'): ?>
<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('transition', [$application, \App\Enums\ServiceRequestStatus::UnderReview])): ?>
<form method="POST" action="<?php echo e(route('employee.applications.decisions', $application)); ?>"><?php echo csrf_field(); ?>
<input type="hidden" name="action" value="start"><input type="hidden" name="decision_token" value="<?php echo e(\Illuminate\Support\Str::uuid()); ?>"><input type="hidden" name="expected_version" value="<?php echo e($application->review_version); ?>"><input type="hidden" name="expected_rules_version" value="<?php echo e($application->service->rules_version); ?>"><input type="hidden" name="expected_fingerprint" value="<?php echo e($fingerprint); ?>">
<button class="btn btn-primary">استلام الطلب وبدء المراجعة</button></form>
<?php else: ?><p>الطلب مسند إلى موظف آخر؛ القرارات متاحة للمختص بالطلب.</p><?php endif; ?>
<?php endif; ?>
<?php $__currentLoopData = $initialTasks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $taskKey => $task): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<article class="card ops-card" style="padding:1.5rem;margin-block:1rem" id="identity-task-<?php echo e($taskKey); ?>">
<h3><?php echo e($task['label']); ?></h3>
<p><strong><?php echo e($task['approved'] ? 'مكتملة' : ($task['ready'] ? 'بانتظار قرار الموظف' : 'أدلة ناقصة أو غير متطابقة')); ?></strong></p>
<p><?php echo e($task['message']); ?></p>
<?php if($task['issues']): ?><ul><?php $__currentLoopData = $task['issues']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $issue): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($issue); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul><?php endif; ?>
<?php if($taskKey === 'photo'): ?>
    <?php if($identityForm->photo?->intact()): ?>
        <?php if (isset($component)) { $__componentOriginale7deb317a8e945f993d9cd3a0785eee2 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale7deb317a8e945f993d9cd3a0785eee2 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.review-image-dialog','data' => ['id' => 'review-citizen-photo','source' => route('citizen.identity-card.photo', $identityForm),'title' => 'الصورة الشخصية للمواطن','label' => 'تكبير الصورة الشخصية','thumbnail' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('review-image-dialog'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['id' => 'review-citizen-photo','source' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('citizen.identity-card.photo', $identityForm)),'title' => 'الصورة الشخصية للمواطن','label' => 'تكبير الصورة الشخصية','thumbnail' => true]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale7deb317a8e945f993d9cd3a0785eee2)): ?>
<?php $attributes = $__attributesOriginale7deb317a8e945f993d9cd3a0785eee2; ?>
<?php unset($__attributesOriginale7deb317a8e945f993d9cd3a0785eee2); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale7deb317a8e945f993d9cd3a0785eee2)): ?>
<?php $component = $__componentOriginale7deb317a8e945f993d9cd3a0785eee2; ?>
<?php unset($__componentOriginale7deb317a8e945f993d9cd3a0785eee2); ?>
<?php endif; ?>
    <?php endif; ?>
    <dl class="review-photo-identity">
        <dt>اسم المواطن</dt><dd><?php echo e($registryIdentity?->name ?? (data_get($identityForm->data, 'applicant_name') ?: $application->citizen->name)); ?></dd>
        <?php if($nationalId = $registryIdentity?->national_id ?: $application->citizen->national_id): ?>
            <dt>الرقم الوطني</dt><dd><bdi><?php echo e($nationalId); ?></bdi></dd>
        <?php else: ?>
            <dt>اسم المستخدم</dt><dd><bdi><?php echo e($application->citizen->username ?: 'غير مسجل'); ?></bdi></dd>
        <?php endif; ?>
    </dl>
    <p>قرار الموافقة هنا لجودة الصورة وملاءمتها. مطابقة صاحبها تُستكمل عند الحضور.</p>
<?php endif; ?>
<?php if($taskKey === 'previous_card'): ?>
<?php ($renewalCopy = app(\App\Services\Identity\IdentityRenewals::class)->cardCopy($identityForm)); ?>
<?php ($renewalPrevious = app(\App\Services\Identity\IdentityRenewals::class)->previous($identityForm)); ?>
<p>رقم البطاقة المسجلة: <bdi><?php echo e($renewalPrevious?->document_number); ?></bdi> — الإصدار: <?php echo e($renewalPrevious?->issued_at?->format('Y-m-d')); ?> — الانتهاء: <?php echo e($renewalPrevious?->expires_at?->format('Y-m-d')); ?></p>
<?php if($renewalCopy): ?><a target="_blank" rel="noopener" href="<?php echo e(route('attachments.preview',$renewalCopy)); ?>">عرض صورة البطاقة السابقة</a><?php endif; ?>
<?php endif; ?>
<?php if($task['comparisons']): ?>
<p>مرجع الوثيقة في سجل المحاكاة: <?php echo e($task['source_id'] ?? 'غير موجود'); ?> — وقت المقارنة: <?php echo e($task['source_checked_at']); ?></p>
<div style="overflow-x:auto"><table class="table"><thead><tr><th scope="col">البيان</th><th scope="col">المرفوع</th><th scope="col">سجل المحاكاة</th><th scope="col">النتيجة</th></tr></thead><tbody>
<?php $__currentLoopData = $task['comparisons']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $comparison): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><tr><th scope="row"><?php echo e($comparison['label']); ?></th><td><?php echo e($comparison['submitted'] ?: 'ناقص'); ?></td><td><?php echo e($comparison['source'] ?: 'غير متاح'); ?></td><td><?php echo e($comparison['match'] ? 'متطابق' : 'ناقص أو مختلف'); ?></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</tbody></table></div>
<?php ($witnessPosition = (int) substr($taskKey, -1)); ?>
<?php if($identityForm->witnesses->firstWhere('position', $witnessPosition)?->selfieIntact()): ?>
<?php if (isset($component)) { $__componentOriginale7deb317a8e945f993d9cd3a0785eee2 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale7deb317a8e945f993d9cd3a0785eee2 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.review-image-dialog','data' => ['id' => 'review-witness-photo-'.$witnessPosition,'source' => route('citizen.identity-card.witness-selfie', [$identityForm, $witnessPosition]),'title' => 'صورة الشاهد '.$witnessPosition.' مع وثيقته','label' => 'عرض صورة الشاهد مع وثيقته','side' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('review-image-dialog'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['id' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute('review-witness-photo-'.$witnessPosition),'source' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('citizen.identity-card.witness-selfie', [$identityForm, $witnessPosition])),'title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute('صورة الشاهد '.$witnessPosition.' مع وثيقته'),'label' => 'عرض صورة الشاهد مع وثيقته','side' => true]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale7deb317a8e945f993d9cd3a0785eee2)): ?>
<?php $attributes = $__attributesOriginale7deb317a8e945f993d9cd3a0785eee2; ?>
<?php unset($__attributesOriginale7deb317a8e945f993d9cd3a0785eee2); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale7deb317a8e945f993d9cd3a0785eee2)): ?>
<?php $component = $__componentOriginale7deb317a8e945f993d9cd3a0785eee2; ?>
<?php unset($__componentOriginale7deb317a8e945f993d9cd3a0785eee2); ?>
<?php endif; ?>
<?php else: ?><p>صورة الشاهد مفقودة أو تعذر التحقق من سلامتها.</p><?php endif; ?>
<p>رقم التواصل في السجل: <?php echo e($task['source_phone'] ?: 'غير متاح'); ?>. سجل الموظفين التجريبي منفصل، ولا توجد مطابقة تلقائية بين السجلين بالاسم.</p>
<?php endif; ?>
<?php if($task['decision']): ?><p>آخر قرار: <?php echo e(($task['decision']->details['outcome'] ?? '') === 'approved' ? 'موافقة' : 'يحتاج استكمالًا'); ?> — <?php echo e($task['decision']->actor?->name); ?> — <?php echo e($task['decision']->decided_at?->format('Y-m-d H:i')); ?></p>
<?php if(!empty($task['decision']->details['note'])): ?><p><?php echo e($task['decision']->details['note']); ?></p><?php endif; ?>
<?php if(!empty($task['decision']->details['consent_reference'])): ?>
<p>دليل موافقة الشاهد المسجل: <?php echo e(($task['decision']->details['consent_method'] ?? '') === 'signed_statement' ? 'إقرار موقع' : 'تأكيد مستقل موثق'); ?> — المرجع: <?php echo e($task['decision']->details['consent_reference']); ?></p>
<?php endif; ?>
<?php endif; ?>
<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('resolveReview', $application)): ?>
<form method="POST" action="<?php echo e(route('employee.applications.identity-step', $application)); ?>"><?php echo csrf_field(); ?>
<input type="hidden" name="task" value="<?php echo e($taskKey); ?>"><input type="hidden" name="decision_token" value="<?php echo e(\Illuminate\Support\Str::uuid()); ?>"><input type="hidden" name="fingerprint" value="<?php echo e($task['fingerprint']); ?>">
<?php if(str_starts_with($taskKey, 'witness_')): ?>
<label for="consent-method-<?php echo e($taskKey); ?>">دليل موافقة الشاهد المستقل</label>
<select class="form-control" name="consent_method" id="consent-method-<?php echo e($taskKey); ?>"><option value="">اختر بعد التحقق من الدليل</option><option value="signed_statement">إقرار شهادة موقع تم فحصه</option><option value="independent_confirmation">تأكيد مستقل من الشاهد تم توثيقه</option></select>
<label for="consent-reference-<?php echo e($taskKey); ?>">مرجع الإقرار أو سجل التأكيد</label>
<input class="form-control" id="consent-reference-<?php echo e($taskKey); ?>" name="consent_reference" maxlength="200" value="<?php echo e(old('task') === $taskKey ? old('consent_reference') : ''); ?>">
<p>هذا توثيق إداري من الموظف بعد فحص الدليل؛ النظام لا يرسل تأكيدًا للشاهد تلقائيًا. لا يُطلب حضوره افتراضيًا.</p>
<?php endif; ?>
<label for="note-<?php echo e($taskKey); ?>">ملاحظة المراجع أو سبب الاستكمال (اختياري)</label><textarea class="form-control" name="note" id="note-<?php echo e($taskKey); ?>" maxlength="1000"><?php echo e(old('task') === $taskKey ? old('note') : ''); ?></textarea>
<label><input type="checkbox" name="confirmed" value="1"> أؤكد إتمام الفحص اليدوي للأدلة المذكورة</label>
<div style="margin-block-start:1rem"><button class="btn btn-primary" name="outcome" value="approved" <?php if(!$task['ready']): echo 'disabled'; endif; ?>>اعتماد مراجعة العنصر</button> <button class="btn btn-outline" name="outcome" value="correction_required">تسجيل نقص في العنصر</button></div>
</form>
<?php endif; ?>
</article>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<p>تسجيل النقص يحفظ الملاحظة داخليًا. لإشعار المواطن وفتح تصحيح العنصر استخدم «إعادة الطلب للاستكمال» أدناه وحدد العنصر المطلوب فقط.</p>
</section>
<?php /**PATH C:\Users\w3h333\e-issuance\resources\views/components/initial-identity-review.blade.php ENDPATH**/ ?>