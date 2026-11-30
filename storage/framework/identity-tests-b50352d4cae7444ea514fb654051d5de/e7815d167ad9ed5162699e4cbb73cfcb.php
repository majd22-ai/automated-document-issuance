<section class="identity-workflow" data-ops-fingerprint-fragment>
    <p class="workflow-warning">ابحث برقم الطلب أو مرجع الاستمارة.</p>
    <?php echo $__env->make('operations.messages', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <form method="get" action="<?php echo e(route('identity-workflow.reception', [], false)); ?>" class="workflow-panel" data-fingerprint-search>
        <label for="fingerprint-reference">مرجع الطلب أو الاستمارة</label>
        <div class="workflow-actions">
            <input id="fingerprint-reference" name="reference" maxlength="100" value="<?php echo e($reference); ?>" placeholder="APP-2026-XXXXX">
            <button class="btn btn-primary" type="submit">بحث</button>
        </div>
    </form>

    <?php if($form): ?>
        <section class="workflow-panel">
            <h4><?php echo e(data_get($form->data, 'applicant_name') ?? $form->citizen?->name); ?></h4>
            <p><bdi><?php echo e($form->application?->reference ?? $form->reference); ?></bdi> · <?php echo e($form->statusLabel()); ?></p>
            <?php if($simpleVisit): ?>
                <?php if($form->application->issuedDocument): ?>
                    <a class="btn btn-primary" href="<?php echo e(route('identity-workflow.simulated-card.show', $form)); ?>">عرض الوثيقة</a>
                <?php else: ?>
                    <form method="post" action="<?php echo e(route('identity-workflow.simulated-card.issue', $form, false)); ?>" data-fingerprint-action data-simple-identity-visit>
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="version" value="<?php echo e($form->version); ?>">
                        <input type="hidden" name="operation_token" value="<?php echo e(\Illuminate\Support\Str::uuid()); ?>">
                        <fieldset class="identity-visit-checks">
                            <legend>تأكيد إجراءات الزيارة التجريبية</legend>
                            <?php $__currentLoopData = ['arrival' => 'تم حضور المواطن إلى المصلحة', 'blood' => 'تم إجراء فحص الدم والمطابقة', 'fingers' => 'تم تسجيل بصمة أصابع المواطن', 'face' => 'تم تسجيل بصمات وجه المواطن']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <label><input type="checkbox" name="visit[<?php echo e($key); ?>]" value="1" required> <?php echo e($label); ?></label>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </fieldset>
                        <button type="submit" class="btn btn-primary">موافق</button>
                        <p data-fingerprint-action-status role="status"></p>
                    </form>
                <?php endif; ?>
            <?php else: ?>
            <?php if($reasons): ?>
                <ul class="workflow-warning" role="status">
                    <?php $__currentLoopData = $reasons; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reason): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($reason); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            <?php endif; ?>
            <?php if($form->arrived_at): ?>
                <p>سُجّل الحضور في <bdi><?php echo e($form->arrived_at->format('Y-m-d H:i')); ?></bdi> بمرجع <bdi><?php echo e($form->arrival_reference); ?></bdi>.</p>
            <?php endif; ?>
            <div class="workflow-actions">
                <?php if($canRecord): ?>
                    <button type="button" class="btn btn-outline" data-ops-load-device="<?php echo e(route('identity-workflow.device', $form, false)); ?>">الانتقال لجهاز البصمة</button>
                <?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('administer', $form)): ?>
                    <a class="btn btn-outline" href="<?php echo e(route('identity-workflow.administration.show', $form)); ?>" target="_blank" rel="noopener">إدارة الطلب</a>
                <?php endif; ?>
            </div>

            <?php if(!$form->arrived_at && in_array($form->status, ['pending_fingerprint_attendance', 'fingerprint_failed'], true)): ?>
                <details>
                    <summary>تسجيل حضور المواطن</summary>
                    <form method="post" action="<?php echo e(route('identity-workflow.arrival', $form, false)); ?>" data-fingerprint-action>
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="version" value="<?php echo e($form->version); ?>">
                        <p><label><input type="checkbox" name="identity_checked" value="1" required> تحققت من هوية المواطن وتطابق بياناته مع الطلب</label></p>
                        <p><label><input type="checkbox" name="documents_checked" value="1" required> تحققت من اكتمال المستندات المطلوبة وصلاحيتها</label></p>
                        <label for="arrival-evidence">رقم وثيقة الإثبات أو وصل الحضور</label>
                        <input id="arrival-evidence" name="evidence_reference" maxlength="150" required>
                        <p><button class="btn btn-primary" type="submit" <?php if(count($reasons)): echo 'disabled'; endif; ?>>تأكيد تسجيل الحضور</button></p>
                        <p data-fingerprint-action-status role="status"></p>
                    </form>
                </details>
            <?php endif; ?>

            <?php if($form->attestation?->status === 'approved' && $form->attestation?->authority_type === 'neighborhood' && $form->attestation?->security_required && $form->attestation?->security_status !== 'recorded_manually'): ?>
                <details>
                    <summary>تسجيل الإجراء الأمني</summary>
                    <?php if($fingerprintReasons): ?>
                        <ul class="workflow-warning">
                            <?php $__currentLoopData = $fingerprintReasons; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reason): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($reason); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>
                    <?php endif; ?>
                    <form method="post" action="<?php echo e(route('identity-workflow.security', $form, false)); ?>" data-fingerprint-action>
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="version" value="<?php echo e($form->version); ?>">
                        <p><label><input type="checkbox" name="paper_checked" value="1" required> تحققت من الوثيقة الأمنية وصلاحيتها وتوقيعاتها</label></p>
                        <label for="security-evidence">رقم مرجع الوثيقة الأمنية</label>
                        <input id="security-evidence" name="evidence_reference" maxlength="150" required>
                        <p><button class="btn btn-primary" type="submit">حفظ الإجراء الأمني</button></p>
                        <p data-fingerprint-action-status role="status"></p>
                    </form>
                </details>
            <?php endif; ?>

            <?php if($form->status === 'returned_to_staff'): ?>
                <details>
                    <summary>إعادة الطلب إلى قائمة الانتظار</summary>
                    <form method="post" action="<?php echo e(route('identity-workflow.administration.requeue', $form, false)); ?>" data-fingerprint-action>
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="version" value="<?php echo e($form->version); ?>">
                        <label for="requeue-note">ملاحظات إعادة الإدراج</label>
                        <textarea id="requeue-note" name="note" maxlength="1500" required></textarea>
                        <p><button class="btn btn-primary" type="submit">إعادة الطلب</button></p>
                        <p data-fingerprint-action-status role="status"></p>
                    </form>
                </details>
            <?php endif; ?>
            <?php endif; ?>
        </section>
    <?php elseif($reference !== ''): ?>
        <p class="workflow-warning" role="status">لم يُعثر على طلب بهذا المرجع ضمن صلاحياتك.</p>
    <?php endif; ?>

    <section class="workflow-panel">
        <h4>الطلبات الحالية</h4>
        <div class="ops-table-wrap">
            <table class="table" aria-label="طلبات استقبال البصمة">
                <thead><tr><th scope="col">المرجع</th><th scope="col">مقدّم الطلب</th><th scope="col">الحالة</th><th scope="col">الإجراء</th></tr></thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $forms; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td><bdi><?php echo e($item->application?->reference ?? $item->reference); ?></bdi></td>
                            <td><?php echo e(data_get($item->data, 'applicant_name') ?? $item->citizen?->name); ?></td>
                            <td><?php echo e($item->statusLabel()); ?></td>
                            <td><a href="<?php echo e(route('identity-workflow.reception', ['reference' => $item->reference], false)); ?>" aria-label="عرض الطلب <?php echo e($item->reference); ?>">عرض</a></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="4">لا توجد طلبات حالية.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php echo e($forms->links()); ?>

    </section>
</section>
<?php /**PATH C:\Users\w3h333\e-issuance\resources\views/identity-workflow/reception.blade.php ENDPATH**/ ?>