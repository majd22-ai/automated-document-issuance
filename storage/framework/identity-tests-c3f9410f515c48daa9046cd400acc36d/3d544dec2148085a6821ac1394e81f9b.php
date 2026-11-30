<?php if(\App\Services\Identity\IdentityJourney::applies($application)): ?>
<?php
  $journeyForm = $application->identityCardForm()->first();
  $journey = app(\App\Services\Identity\IdentityJourney::class);
  $journeyCharge = $application->charge()->with('postalCollection')->first();
  $journeyPaid = $journey->paid($application);
  $journeyStaff = auth()->user()->can('recordOperations', $application);
  $journeyEditable = $journeyStaff && $application->status==='accepted' && $journeyForm->arrived_at && $journeyForm->status!=='demo_completed' && ! $journeyForm->operations()->where('form_revision',$journeyForm->revision)->where('result','success')->exists();
?>
<section class="card ops-card identity-journey" style="padding:1.5rem;margin-block:1rem" aria-label="ملف معاملة الهوية">
<h2>ملف معاملة الهوية — <?php echo e($application->reference); ?></h2><p><?php echo e($application->statusLabel()); ?> — <?php echo e($journeyForm->statusLabel()); ?></p>
<p>القبول المبدئي يسبق السداد والزيارة، والاعتماد النهائي يسبق الإصدار، ويكتمل الطلب بعد التسليم الموثق.</p>
<h3>الفاتورة والتحصيل البريدي</h3>
<?php if($journeyCharge): ?><p>رقم الفاتورة: <bdi><?php echo e($journeyCharge->invoice_number); ?></bdi> — <?php echo e($journeyCharge->amount); ?> <?php echo e($journeyCharge->currency); ?> — <?php echo e($journeyCharge->statusLabel()); ?></p>
<?php if($journeyCharge->postalCollection): ?><p>سند البريد: <bdi><?php echo e($journeyCharge->postalCollection->receipt_reference); ?></bdi> — <?php echo e($journeyCharge->postalCollection->collected_at->format('Y-m-d H:i')); ?></p><?php endif; ?>
<?php else: ?><p>تصدر الفاتورة تلقائيًا بعد القبول المبدئي.</p><?php endif; ?>
<h3>موعد الحضور الواحد</h3>
<?php $__currentLoopData = $application->appointments()->with('slot')->latest('id')->get(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $journeyBooking): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><p><?php echo e($journeyBooking->slot?->center); ?> — <?php echo e($journeyBooking->slot?->starts_at->setTimezone(config('operations.timezone'))->format('Y-m-d H:i')); ?> — <?php echo e($journeyBooking->statusLabel()); ?></p><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php if($journeyForm->isRenewal()): ?><p>أحضر أصل البطاقة السابقة لمطابقتها عند الحضور.</p><?php else: ?><p>تُستكمل محاكاة فحص الدم والتقاط الوجه وبصمة الأصابع في زيارة واحدة داخل المركز.</p><?php endif; ?>
<?php if($journeyStaff && $application->status==='accepted' && $journeyPaid && ! $journeyForm->arrived_at): ?>
<p><a class="btn btn-outline" href="<?php echo e(route('employee.applications.operations',$application->id)); ?>">تحديد موعد الحضور أو إعادة جدولته</a></p>
<?php endif; ?>
<?php if($journeyStaff && $application->status==='accepted' && $journeyPaid): ?>
<p><a class="btn btn-outline" href="<?php echo e(route('identity-workflow.reception',['reference'=>$application->reference])); ?>"
    <?php if(\App\Services\FingerprintService::canUse(auth()->user())): ?> data-ops-open="fingerprint" data-ops-fingerprint-reference="<?php echo e($application->reference); ?>" aria-controls="operations-tools" <?php endif; ?>>الاستقبال وتسجيل الحضور</a></p>
<?php endif; ?>
<p>الحضور: <?php echo e($journeyForm->arrived_at?->format('Y-m-d H:i') ?? 'لم يُسجل'); ?></p>
<h3>أدلة الزيارة</h3>
<?php $__currentLoopData = ['blood_result'=>'نتيجة فحص الدم','card_photo'=>'صورة الوجه المخصصة للبطاقة']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $journeyKind=>$journeyLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<?php if($journeyForm->isRenewal() && $journeyKind === 'blood_result') continue; ?>
<?php ($journeyEvidence = $journey->evidence($journeyForm,$journeyKind)); ?>
<article style="border-block-start:1px solid #ddd;padding-block:1rem"><h4><?php echo e($journeyLabel); ?></h4>
<?php if($journeyEvidence): ?><p>الحالة: <?php echo e(['pending'=>'بانتظار المراجعة','approved'=>'مقبول','rejected'=>'مرفوض','requires_correction'=>'يحتاج إلى استكمال'][$journeyEvidence->status] ?? $journeyEvidence->status); ?> — <?php echo e($journeyEvidence->reason); ?></p><a target="_blank" rel="noopener" href="<?php echo e(route('identity-workflow.evidence.file',$journeyEvidence)); ?>">عرض الملف الخاص</a>
<?php if($journeyEditable && $journeyEvidence->status==='pending'): ?>
<form method="POST" action="<?php echo e(route('identity-workflow.evidence.review',$journeyEvidence)); ?>"><?php echo csrf_field(); ?><input type="hidden" name="version" value="<?php echo e($journeyForm->version); ?>"><label>نتيجة المراجعة<select class="form-control" name="status" required><option value="approved">قبول</option><option value="rejected">رفض</option><option value="requires_correction">طلب استكمال</option></select></label><label>سبب الرفض أو الاستكمال<input class="form-control" name="reason" maxlength="1000"></label><button class="btn btn-outline">توثيق المراجعة</button></form>
<?php endif; ?>
<?php else: ?><p>لم يُرفق دليل لهذه النسخة.</p><?php endif; ?>
<?php if($journeyEditable): ?>
<form method="POST" enctype="multipart/form-data" action="<?php echo e(route('identity-workflow.evidence.store',$journeyForm)); ?>" <?php if($journeyKind==='card_photo'): ?> data-card-camera <?php endif; ?>><?php echo csrf_field(); ?><input type="hidden" name="version" value="<?php echo e($journeyForm->version); ?>"><input type="hidden" name="kind" value="<?php echo e($journeyKind); ?>"><label><?php echo e($journeyLabel); ?><input class="form-control" type="file" name="file" accept="<?php echo e($journeyKind==='card_photo'?'image/jpeg,image/png':'image/jpeg,image/png,application/pdf'); ?>" <?php if($journeyKind==='card_photo'): ?> capture="user" <?php endif; ?> required></label>
<?php if($journeyKind==='card_photo'): ?><button type="button" class="btn btn-outline" data-camera-start>فتح الكاميرا</button><video autoplay playsinline muted hidden style="max-width:100%;width:360px"></video><button type="button" class="btn btn-outline" data-camera-capture hidden>التقاط الصورة</button><p role="status" data-camera-status></p><?php endif; ?>
<button class="btn btn-primary">حفظ دليل جديد مع إبقاء التاريخ</button></form>
<?php endif; ?></article>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php if(!$journeyForm->isRenewal()): ?>
<h3>الشاهدان</h3><p><?php echo e($journeyForm->witness_attendance_reason ? 'طُلب حضورهما بسبب: '.$journeyForm->witness_attendance_reason : 'تراجع بياناتهما ومصادقاتهما المقدمة؛ لا يُطلب حضور إضافي افتراضيًا.'); ?></p>
<?php if($journeyStaff && in_array($application->status,['submitted','under_review','accepted']) && ! $journeyForm->operations()->where('form_revision',$journeyForm->revision)->where('result','success')->exists()): ?>
<details><summary>طلب حضور استثنائي للشاهدين أو تسجيل التحقق</summary><form method="POST" action="<?php echo e(route('identity-workflow.witnesses',$journeyForm)); ?>"><?php echo csrf_field(); ?><input type="hidden" name="version" value="<?php echo e($journeyForm->version); ?>"><label>السبب أو مرجع فحص الوثائق<input class="form-control" name="reason" minlength="3" maxlength="1000" required></label><?php if($journeyForm->arrived_at && $journeyForm->witness_attendance_reason): ?><label><input type="checkbox" name="present_and_verified" value="1"> حضر الشاهدان وفحصت وثائقهما وقبلتها</label><?php endif; ?><button class="btn btn-outline">حفظ إجراء الشاهدين</button></form></details>
<?php endif; ?>
<?php endif; ?>
<h3>البصمة والمراجعة النهائية</h3><p><?php echo e($journeyForm->fingerprintStatusLabel()); ?></p>
<?php $__currentLoopData = $journeyForm->operations()->latest('id')->get(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $journeyOperation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><p><?php echo e($journeyOperation->executed_at->format('Y-m-d H:i')); ?> — <?php echo e($journeyOperation->resultLabel()); ?> — <?php echo e($journeyOperation->sourceLabel()); ?></p><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php if($journeyStaff && $journeyForm->arrived_at && ! $journey->evidenceReasons($journeyForm) && $application->status==='accepted' && in_array($journeyForm->status,['pending_fingerprint_attendance','fingerprint_failed'])): ?><span class="btn btn-outline" style="opacity:.5;cursor:default" title="افتح لوحة المحاكاة الجانبية لإجراء البصمة">إجراء محاكاة البصمة (من اللوحة الجانبية)</span><?php endif; ?>
<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('administer',$journeyForm)): ?><?php if(in_array($journeyForm->status,['pending_administrative_review','returned_to_staff']) || ($journeyForm->status==='demo_completed' && $application->status==='approved' && !$application->issuedDocument)): ?><a class="btn btn-outline" href="<?php echo e(route('identity-workflow.administration.show',$journeyForm)); ?>">المراجعة الإدارية والاعتماد النهائي أو التصحيح قبل الإصدار</a><?php endif; ?> <?php endif; ?>
<h3>الإصدار والتسليم</h3>
<?php if($application->issuedDocument): ?><p>الوثيقة الداخلية: <bdi><?php echo e($application->issuedDocument->document_number); ?></bdi> — التسليم: <?php echo e($application->issuedDocument->delivery?->status); ?></p><?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('deliverDocument',$application)): ?><a class="btn btn-outline" href="<?php echo e(route('employee.documents.show',$application->issuedDocument)); ?>">تجهيز الوثيقة وتوثيق الاستلام</a><?php endif; ?>
<?php elseif($application->status==='approved'): ?><?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('issueDocument',$application)): ?><a class="btn btn-primary" href="<?php echo e(route('employee.issuance.review',$application->id)); ?>">فحص الجاهزية وإصدار الوثيقة</a><?php endif; ?> <?php else: ?><p>الإصدار متاح بعد الاعتماد النهائي فقط.</p><?php endif; ?>
<h3>سجل أدلة الزيارة</h3><ul><?php $__currentLoopData = $journeyForm->visitEvidence()->get(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $historyEvidence): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($historyEvidence->created_at->format('Y-m-d H:i')); ?> — نسخة <?php echo e($historyEvidence->form_revision); ?> — <?php echo e($historyEvidence->kind==='card_photo'?'صورة البطاقة':'نتيجة الدم'); ?> — <?php echo e($historyEvidence->status); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul>
<h3>الخط الزمني للمعاملة</h3><ol><?php $__currentLoopData = app(\App\Services\Tracking\ApplicationTimeline::class)->rows($application); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $journeyEntry): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($journeyEntry->occurred_at); ?> — <?php echo e(\App\Services\Tracking\ApplicationTimeline::LABELS[$journeyEntry->action] ?? 'تحديث مسجل'); ?><?php if($journeyEntry->public_reason): ?><p><?php echo e($journeyEntry->public_reason); ?></p><?php endif; ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ol>
</section>
<?php if (! $__env->hasRenderedOnce('b1657f28-851e-459e-bd4b-bd2f2008a6e8')): $__env->markAsRenderedOnce('b1657f28-851e-459e-bd4b-bd2f2008a6e8'); ?> <?php $__env->startPush('scripts'); ?><script src="<?php echo e(asset('js/identity-card-camera.js')); ?>" defer></script><?php $__env->stopPush(); ?> <?php endif; ?>
<?php endif; ?>
<?php /**PATH C:\Users\w3h333\e-issuance\resources\views/components/identity-journey.blade.php ENDPATH**/ ?>