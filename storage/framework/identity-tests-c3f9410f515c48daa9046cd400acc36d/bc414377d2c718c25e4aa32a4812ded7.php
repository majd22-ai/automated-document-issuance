<?php $__env->startSection('title', 'جهاز بصمة الأصابع — ' . $form->application?->reference ?? $form->reference); ?>
<?php if(empty($toolsFragment)): ?>
<?php $__env->startPush('styles'); ?>
<link rel="stylesheet" href="<?php echo e(asset('css/identity-workflow.css')); ?>">
<link rel="stylesheet" href="<?php echo e(asset('css/simulation-modals.css')); ?>?v=<?php echo e(filemtime(public_path('css/simulation-modals.css'))); ?>">
<?php $__env->stopPush(); ?>
<?php $__env->startPush('scripts'); ?>
<script src="<?php echo e(asset('js/simulation-modals.js')); ?>?v=<?php echo e(filemtime(public_path('js/simulation-modals.js'))); ?>" defer></script>
<?php $__env->stopPush(); ?>
<?php endif; ?>

<?php $__env->startSection('content'); ?>
<?php if(empty($toolsFragment)): ?>
<?php echo $__env->make('components.identity-journey', ['application' => $form->application], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php endif; ?>
<section <?php if(!empty($toolsFragment)): ?> data-ops-fingerprint-fragment <?php endif; ?> class="<?php echo e(empty($toolsFragment) ? 'section' : ''); ?>">
<div class="<?php echo e(empty($toolsFragment) ? 'container ' : ''); ?>identity-workflow">
  <h1>محاكاة البصمة وإجراءات البطاقة</h1>
  <p class="workflow-warning">
    محاكاة جهاز القياس الحيومتري داخل بيئة الاختبار.
    لا يُمثّل عملية بيومترية حقيقية ولا يتصل بأجهزة فعلية.
    هذه المحاكاة لأغراض التطوير والاختبار فحسب.
  </p>

  <?php if(!empty($toolsFragment)): ?>
  <button type="button" class="sim-btn sim-btn-outline" data-ops-fingerprint-back
          style="display:inline-flex;margin-bottom:1.25rem">
    ← العودة إلى الاستقبال
  </button>
  <?php else: ?>
  <a href="<?php echo e(route('identity-workflow.reception', ['reference' => $form->application?->reference])); ?>"
     class="sim-btn sim-btn-outline" style="display:inline-flex;margin-bottom:1.25rem">
    ← العودة إلى الاستقبال
  </a>
  <?php endif; ?>

  <?php if($form->journey_version === 1 && $form->application?->service_code === 'identity-first-issue'): ?>
    <?php ($visitJourney = app(\App\Services\Identity\IdentityJourney::class)); ?>
    <section class="workflow-panel">
      <h2>إجراءات الزيارة في المركز</h2>
      <?php if(!$form->arrived_at): ?>
        <p>سجّل حضور المواطن من شاشة الاستقبال لبدء إجراءات الزيارة.</p>
      <?php else: ?>
        <?php $__currentLoopData = ['blood_result' => '١. فحص الدم التجريبي', 'card_photo' => '٢. محاكاة التقاط الوجه']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kind => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <?php ($visitEvidence = $visitJourney->evidence($form, $kind)); ?>
          <h3><?php echo e($label); ?></h3>
          <?php if($visitEvidence?->status === 'approved' && $visitEvidence->attachment?->intact()): ?>
              <p><?php echo e($visitEvidence->reason ?: 'حُفظ واعتمد في سجل الزيارة.'); ?></p>
          <?php elseif(!$latestSuccess && $form->application->status === 'accepted'): ?>
            <?php if($kind === 'card_photo' && $visitJourney->evidence($form, 'blood_result')?->status !== 'approved'): ?>
                <p>سجّل نتيجة فحص الدم أولًا.</p>
            <?php else: ?>
              <form method="POST" action="<?php echo e(route('identity-workflow.evidence.simulate', $form, false)); ?>" data-fingerprint-action>
                <?php echo csrf_field(); ?>
                <input type="hidden" name="version" value="<?php echo e($form->version); ?>">
                <input type="hidden" name="kind" value="<?php echo e($kind); ?>">
                <?php if($kind === 'blood_result'): ?>
                  <label for="visit-blood-type">فصيلة الدم التجريبية</label>
                  <select id="visit-blood-type" name="blood_type" class="form-control" required>
                    <option value="">اختر الفصيلة</option>
                    <?php $__currentLoopData = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                      <option value="<?php echo e($group); ?>"><?php echo e($group); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                  </select>
                <?php else: ?>
                  <p>تستخدم المحاكاة صورة الطلب لإنتاج صورة البطاقة التجريبية.</p>
                <?php endif; ?>
                <button type="submit" class="btn btn-outline"><?php echo e($kind === 'blood_result' ? 'تسليم نتيجة فحص الدم' : 'محاكاة بصمة الوجه'); ?></button>
                <p data-fingerprint-action-status role="status"></p>
              </form>
            <?php endif; ?>
          <?php endif; ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <h3>٣. محاكاة بصمة الأصابع</h3>
        <p>بعد حفظ نتيجة الدم وصورة الوجه، سجّل بصمة الأصابع.</p>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  
  <div class="workflow-panel">
    <div class="sim-details">
      <div class="sim-detail-group">
        <dt>رقم الطلب</dt>
        <dd dir="ltr"><?php echo e($form->application?->reference ?? $form->reference); ?></dd>
      </div>
      <div class="sim-detail-group">
        <dt>اسم مقدّم الطلب</dt>
        <dd><?php echo e($form->data['applicant_name'] ?? 'غير محدد'); ?></dd>
      </div>
      <div class="sim-detail-group">
        <dt>رمز العملية</dt>
        <dd dir="ltr" style="font-family:monospace;font-size:.85rem"><?php echo e($operationToken); ?></dd>
      </div>
      <div class="sim-detail-group">
        <dt>حالة البصمة</dt>
        <dd><?php echo e($form->fingerprintStatusLabel()); ?></dd>
      </div>
    </div>
  </div>

  <?php if($errors->any()): ?>
    <div class="sim-alert sim-alert-error" role="alert" style="margin-bottom:1rem">
      <span class="sim-alert-icon" aria-hidden="true">✗</span>
      <div><?php echo e($errors->first()); ?></div>
    </div>
  <?php endif; ?>

  <?php if(count($reasons)): ?>
    <div class="sim-alert sim-alert-warning" role="alert" style="margin-bottom:1rem">
      <span class="sim-alert-icon" aria-hidden="true">⚠</span>
      <ul style="margin:0;padding-inline-start:1.2rem">
        <?php $__currentLoopData = $reasons; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reason): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($reason); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
      </ul>
    </div>
  <?php endif; ?>

  <?php if($latestSuccess): ?>
    <div class="sim-alert sim-alert-success" role="status" style="margin-bottom:1rem">
      <span class="sim-alert-icon" aria-hidden="true">✓</span>
      <div><?php echo e($latestSuccess->resultLabel()); ?> — تمّ تسجيل بصمة الأصابع بنجاح.</div>
    </div>
  <?php endif; ?>

  <?php if($form->application && auth()->user()->can('simulateIdentityVisit', $form->application)): ?>
    <?php if($form->application->issuedDocument): ?>
      <a class="btn btn-outline" href="<?php echo e(route('identity-workflow.simulated-card.show', $form)); ?>">طباعة</a>
    <?php elseif($latestSuccess?->source === 'simulation' && !count($reasons)): ?>
      <form method="POST" action="<?php echo e(route('identity-workflow.simulated-card.issue', $form)); ?>" data-fingerprint-action>
        <?php echo csrf_field(); ?>
        <input type="hidden" name="version" value="<?php echo e($form->version); ?>">
        <input type="hidden" name="operation_token" value="<?php echo e($operationToken); ?>">
        <button class="btn btn-primary" type="submit">طباعة</button>
        <p data-fingerprint-action-status role="status"></p>
      </form>
    <?php endif; ?>
  <?php endif; ?>

  
  <div style="margin-bottom:1.5rem">
    <button class="sim-trigger-btn" type="button"
            data-fp-open
            <?php if(count($reasons) || $latestSuccess): echo 'disabled'; endif; ?>
            aria-haspopup="dialog" aria-controls="sim-fp-modal">
      <span aria-hidden="true">👆</span>
      <?php echo e($latestSuccess ? 'تمّ التسجيل' : (count($reasons) ? 'لا يمكن البدء (توجد موانع)' : 'بدء تسجيل بصمة الأصابع')); ?>

    </button>
  </div>

  
  <dialog id="sim-fp-modal" class="sim-modal-dialog" aria-labelledby="fp-modal-title">
    <div class="sim-modal-head">
      <h2 id="fp-modal-title" class="sim-modal-title">
        <span class="sim-icon" aria-hidden="true">👆</span>
        تسجيل بصمة الأصابع
      </h2>
      <button class="sim-modal-close" type="button" data-sim-close aria-label="إغلاق النافذة">✕</button>
    </div>
    <div class="sim-modal-body">
      <div class="sim-alert sim-alert-warning" role="note">
        <span class="sim-alert-icon" aria-hidden="true">⚠</span>
        <div>محاكاة بيئة اختبار — لا تتصل بجهاز بصمة حقيقي.</div>
      </div>

      
      <div class="sim-fingerprint-wrap">
        <svg class="sim-fingerprint-svg" viewBox="0 0 160 180" role="img" aria-label="مؤشر جهاز بصمة الأصابع">
          <g fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round">
            <path d="M25 82C25 10 135 10 135 82M36 92C26 30 125 20 124 83M48 110C29 49 112 30 113 83L110 111M60 128C35 64 99 45 101 83L98 130M73 145C55 113 50 64 81 63C107 65 80 116 90 149M20 106L29 132M135 98L127 139M42 142L53 158M75 81C68 97 80 126 77 159"/>
          </g>
        </svg>

        <p id="sim-fp-state" role="status">
          <?php echo e($latestSuccess ? $latestSuccess->resultLabel() : (count($reasons) ? 'لا يمكن البدء: توجد موانع' : 'جاهز — اضغط بدء التسجيل')); ?>

        </p>

        <progress id="sim-fp-progress" class="sim-progress" max="100"
                  value="<?php echo e($latestSuccess ? 100 : 0); ?>"
                  aria-label="تقدم عملية البصمة" style="width:100%">
        </progress>
      </div>

      <div id="sim-fp-result" aria-live="polite"></div>

      <form method="POST" action="<?php echo e(route('identity-workflow.capture', $form)); ?>"
            data-fp-form <?php if(!empty($toolsFragment)): ?> data-fingerprint-action <?php endif; ?> novalidate>
        <?php echo csrf_field(); ?>
        <input type="hidden" name="version" value="<?php echo e($form->version); ?>">
        <input type="hidden" name="operation_token" value="<?php echo e($operationToken); ?>">

        <label class="sim-check">
          <input type="checkbox" name="simulate_failure" value="1">
          <span>محاكاة فشل العملية (للاختبار)</span>
        </label>

        <div class="sim-actions">
          <button class="sim-btn sim-btn-primary" type="submit"
                  <?php if(count($reasons) || $latestSuccess): echo 'disabled'; endif; ?>
                  data-fp-start>
            <span aria-hidden="true">▶</span> بدء تسجيل البصمة
          </button>
          <?php if(empty($toolsFragment)): ?>
          <a class="sim-btn sim-btn-outline"
             href="<?php echo e(route('identity-workflow.device', $form)); ?>">
            تحديث / إعادة التهيئة
          </a>
          <?php else: ?>
          <button type="button" class="sim-btn sim-btn-outline" data-ops-load-device="<?php echo e(route('identity-workflow.device', $form, false)); ?>">
            تحديث / إعادة التهيئة
          </button>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </dialog>

  
  <?php if(config('identity_card.fingerprint.manual_result_enabled', false)): ?>
    <div class="workflow-panel">
      <h2>إدخال نتيجة يدوية</h2>
      <p class="workflow-warning">
        هذا الخيار للحالات الطارئة فقط. يُسجَّل الإدخال اليدوي بشكل مستقل.
      </p>
      <form method="POST" action="<?php echo e(route('identity-workflow.manual', $form)); ?>">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="version" value="<?php echo e($form->version); ?>">
        <input type="hidden" name="operation_token" value="<?php echo e((string) \Illuminate\Support\Str::uuid()); ?>">
        <div class="workflow-field">
          <label for="manual-result">النتيجة</label>
          <select name="result" id="manual-result" required>
            <option value="success">نجاح</option>
            <option value="failure">فشل</option>
          </select>
          <?php $__errorArgs = ['result'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="workflow-error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        <div class="workflow-field">
          <label for="manual-evidence">رقم مرجع الإثبات</label>
          <input name="evidence_reference" id="manual-evidence" required value="<?php echo e(old('evidence_reference')); ?>">
          <?php $__errorArgs = ['evidence_reference'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="workflow-error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        <div class="workflow-field">
          <label for="manual-executed">تاريخ ووقت التنفيذ الفعلي للعملية</label>
          <input type="datetime-local" name="executed_at" id="manual-executed" required value="<?php echo e(old('executed_at')); ?>">
          <?php $__errorArgs = ['executed_at'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="workflow-error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        <label class="sim-check">
          <input type="checkbox" name="manual_confirmed" value="1" required>
          <span>أؤكد أن هذه النتيجة صحيحة وتستوفي متطلبات السياسة المعتمدة</span>
        </label>
        <?php $__errorArgs = ['manual_confirmed'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="workflow-error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        <div class="workflow-actions">
          <button class="btn btn-outline">حفظ النتيجة اليدوية</button>
        </div>
      </form>
    </div>
  <?php endif; ?>

  
  <div class="workflow-panel">
    <h2>سجل العمليات</h2>
    <div class="sim-table-wrap">
      <table class="sim-table">
        <thead>
          <tr>
            <th>المرجع</th>
            <th>المصدر</th>
            <th>النتيجة</th>
            <th>التاريخ</th>
            <th>المشغّل</th>
            <th>ملاحظات</th>
          </tr>
        </thead>
        <tbody>
          <?php $__empty_1 = true; $__currentLoopData = $operations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $operation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td dir="ltr"><?php echo e($operation->reference); ?></td>
              <td><?php echo e($operation->sourceLabel()); ?></td>
              <td>
                <span class="sim-status-badge <?php echo e($operation->result === 'success' ? 'approved' : 'rejected'); ?>">
                  <?php echo e($operation->resultLabel()); ?>

                </span>
              </td>
              <td dir="ltr"><?php echo e($operation->executed_at?->format('Y-m-d H:i')); ?></td>
              <td><?php echo e($operation->operator?->name); ?></td>
              <td><?php echo e($operation->error_detail ?: $operation->evidence_reference ?: '—'); ?></td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="6" style="text-align:center;color:var(--text-secondary);padding:2rem">لا توجد عمليات مسجّلة.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make(!empty($toolsFragment) ? 'layouts.operations-tool-fragment' : 'layouts.public', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\w3h333\e-issuance\resources\views/identity-workflow/device.blade.php ENDPATH**/ ?>