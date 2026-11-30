<?php $__env->startSection('title','مراجعة الطلب واعتماده'); ?>
<?php $__env->startSection('content'); ?>
<section class="section"><div class="container"><div class="ops-page-head"><h1>مراجعة الطلب واعتماده</h1><p class="ops-help">راجع تفاصيل الطلب والمرفقات ونتائج التحقق قبل تسجيل قرار المراجعة.</p></div><?php echo $__env->make('operations.messages', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<p>الموظف المسؤول: <?php echo e($application->assignee?->name ?? 'غير مسند'); ?> — آخر تحديث <?php echo e($application->updated_at?->format('Y-m-d H:i')); ?> — نسخة المراجعة <?php echo e($application->review_version); ?></p>
<?php ($initialIdentity = \App\Services\Identity\IdentityJourney::applies($application) && in_array($application->status, ['submitted', 'under_review', 'requires_correction'], true)); ?>
<?php if($initialIdentity): ?>
<?php echo $__env->make('components.initial-identity-review', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<details><summary>نتائج النظام وبيانات الطلب — افتحها عند وجود اختلاف</summary>
<?php endif; ?>
<div class="card ops-card" style="padding:1.5rem"><?php echo $__env->make('components.request-details', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
<?php if (! ($initialIdentity)): ?>
<?php echo $__env->make('components.identity-journey', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php endif; ?>
<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('viewAnyDemoCivilRegistry', \App\Models\User::class)): ?>
    <button type="button" class="btn btn-outline" data-demo-registry-open data-ops-open="demo" aria-controls="operations-tools">فتح السجل المدني التجريبي</button>
<?php endif; ?>
<?php if($application->identityCardForm): ?><p><a class="btn btn-outline" href="<?php echo e(route('employee.identity-card.show', $application->identityCardForm)); ?>">فتح استمارة البطاقة والصورة وبيانات الشاهدين</a></p><?php endif; ?>
<?php echo $__env->make('components.citizen-details',['citizen'=>$application->citizen,'missing'=>$application->citizen->missingCitizenFields()], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<p><a href="<?php echo e(route('employee.citizens.show',$application->user_id)); ?>">الوثائق المسجلة للمواطن وبياناته المرتبطة</a></p>
<section class="card ops-card" style="padding:1.5rem;margin-block:1rem"><h2>نتيجة التحقق الحالية للقبول</h2><?php echo $__env->make('components.requirements-result',['requirementsResult'=>$report->toArray()], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><details><summary>متطلبات الاعتماد النهائي وتشمل الشروط المؤجلة لما قبل الإصدار</summary><?php echo $__env->make('components.requirements-result',['requirementsResult'=>$approvalReport->toArray()], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></details></section>
<?php if($initialIdentity): ?></details><?php endif; ?>
<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('assignReview',$application)): ?>
<?php if(in_array($application->status,['submitted','under_review','requires_correction'])): ?>
<form class="card ops-card" style="padding:1.5rem" method="POST" action="<?php echo e(route('employee.applications.assignment',$application->id)); ?>"><?php echo csrf_field(); ?><input type="hidden" name="decision_token" value="<?php echo e(\Illuminate\Support\Str::uuid()); ?>"><input type="hidden" name="expected_version" value="<?php echo e($application->review_version); ?>"><h2>إسناد الطلب</h2><label for="review-assignee" style="display:block;margin-block:1rem .4rem">الموظف المختص</label><select class="form-control" name="assigned_to" id="review-assignee" required><?php $__currentLoopData = $reviewers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reviewer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($reviewer->id); ?>" <?php if($application->assigned_to===$reviewer->id): echo 'selected'; endif; ?>><?php echo e($reviewer->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select><label for="assignment-reason" style="display:block;margin-block:1rem .4rem">سبب الإسناد أو تغييره (داخلي)</label><input class="form-control" name="reason" id="assignment-reason" maxlength="1000" required><div style="margin-block-start:1rem"><button class="btn btn-outline">حفظ الإسناد</button></div></form>
<?php endif; ?> <?php endif; ?>
<?php $__currentLoopData = ['start'=>['submitted',\App\Enums\ServiceRequestStatus::UnderReview,'استلام الطلب وبدء المراجعة'],'accept'=>['under_review',\App\Enums\ServiceRequestStatus::Accepted,'قبول الطلب بعد المراجعة'],'return'=>['under_review',\App\Enums\ServiceRequestStatus::RequiresCorrection,'إعادة الطلب للاستكمال'],'reject'=>['under_review',\App\Enums\ServiceRequestStatus::Rejected,'رفض الطلب نهائيًا'],'approve'=>['accepted',\App\Enums\ServiceRequestStatus::Approved,'اعتماد تمهيدًا للإصدار']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $action=>$definition): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<?php if($initialIdentity && $action === 'start') continue; ?>
<?php if($application->status===$definition[0] && auth()->user()->can('transition',[$application,$definition[1]]) && !($action==='approve' && \App\Services\Identity\IdentityJourney::applies($application))): ?>
<?php ($decisionTitle = $action==='accept' && \App\Services\Identity\IdentityJourney::applies($application) ? 'قبول مبدئي وإنشاء الفاتورة' : $definition[2]); ?>
<?php if($initialIdentity && in_array($action, ['return', 'reject'])): ?><details><summary><?php echo e($decisionTitle); ?></summary><?php endif; ?>
<section class="card ops-card" style="padding:1.5rem;margin-block:1rem"><h2><?php echo e($decisionTitle); ?></h2><form method="POST" action="<?php echo e(route('employee.applications.decisions',$application->id)); ?>"><?php echo csrf_field(); ?><input type="hidden" name="action" value="<?php echo e($action); ?>"><input type="hidden" name="decision_token" value="<?php echo e(\Illuminate\Support\Str::uuid()); ?>"><input type="hidden" name="expected_version" value="<?php echo e($application->review_version); ?>"><input type="hidden" name="expected_rules_version" value="<?php echo e($application->service->rules_version); ?>"><input type="hidden" name="expected_fingerprint" value="<?php echo e($fingerprint); ?>">
<?php if($action === 'accept' && $initialIdentity && $application->service_code === 'identity-first-issue'): ?>
    <?php ($existingVisit = app(\App\Services\Operations\AppointmentBookings::class)->existingForAcceptance($application)?->slot); ?>
    <?php if($existingVisit): ?>
        <p>موعد الحضور المسجل <bdi><?php echo e($existingVisit->starts_at->setTimezone(config('operations.timezone'))->format('Y-m-d H:i')); ?></bdi> · <?php echo e($existingVisit->center); ?></p>
    <?php else: ?>
    <?php ($visitSlots = \App\Models\AppointmentSlot::where('government_service_id', $application->government_service_id)->where('is_active', true)->where('starts_at', '>', now())->withCount(['bookings as reserved' => fn ($query) => $query->whereIn('status', ['booked', 'confirmed', 'completed', 'no_show'])])->orderBy('starts_at')->get()->filter(fn ($slot) => $slot->reserved < $slot->capacity)); ?>
    <?php if($visitSlots->isNotEmpty()): ?>
    <label for="accept-visit-slot">موعد الحضور</label>
    <select name="appointment_slot_id" id="accept-visit-slot" class="form-control" required>
        <option value="">اختر موعدًا متاحًا</option>
        <?php $__currentLoopData = $visitSlots; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $slot): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($slot->id); ?>" <?php if((int) old('appointment_slot_id') === $slot->id): echo 'selected'; endif; ?>><?php echo e($slot->starts_at->setTimezone(config('operations.timezone'))->format('Y-m-d H:i')); ?> — <?php echo e($slot->center); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
    <?php else: ?>
        <label for="visit-start">تاريخ ووقت الحضور</label>
        <input id="visit-start" class="form-control" type="datetime-local" name="visit_starts_at" value="<?php echo e(old('visit_starts_at')); ?>" required>
        <label for="visit-center">مركز الحضور</label>
        <input id="visit-center" class="form-control" name="visit_center" value="<?php echo e(old('visit_center')); ?>" maxlength="150" required>
        <p>مدة الموعد 30 دقيقة بتوقيت <?php echo e(config('operations.timezone')); ?>.</p>
    <?php endif; ?>
    <?php endif; ?>
    <p>يظهر الموعد للمواطن بعد تأكيد السداد.</p>
<?php endif; ?>
<?php if(in_array($action,['return','reject'])): ?><label for="public-<?php echo e($action); ?>" style="display:block;margin-block:1rem .4rem">السبب الذي يظهر للمواطن</label><textarea class="form-control" name="public_reason" id="public-<?php echo e($action); ?>" minlength="3" maxlength="2000" required></textarea><?php endif; ?>
<?php if($action==='return'): ?><p>حدد نقصًا أو أكثر. field لحقل النموذج، attachment لرمز المرفق، requirement لرمز شرط التحقق، أو other لاستكمال يدوي.</p>
<?php if($initialIdentity): ?>
<p>لإعادة عنصر محدد اختر «شرط تحقق» واستخدم <bdi>initial_identity.photo</bdi> للصورة.
<?php if($application->identityCardForm->isRenewal()): ?>
استخدم <bdi>initial_identity.previous_card</bdi> للبطاقة السابقة.
<?php else: ?>
استخدم <bdi>initial_identity.witness_1</bdi> للشاهد الأول أو <bdi>initial_identity.witness_2</bdi> للشاهد الثاني.
<?php endif; ?>
</p>
<?php endif; ?>
<?php for($i=0;$i<5;$i++): ?><fieldset style="margin-block:1rem"><legend>نقص <?php echo e($i+1); ?> <?php echo e($i===0?'(مطلوب)':'(اختياري)'); ?></legend><label for="type-<?php echo e($i); ?>" style="display:block;margin-block:1rem .4rem">النوع</label><select class="form-control" name="deficiencies[<?php echo e($i); ?>][target_type]" id="type-<?php echo e($i); ?>"><option value="other">استكمال يدوي</option><option value="field">حقل في النموذج</option><option value="attachment">مرفق</option><option value="requirement">شرط تحقق</option></select><label for="key-<?php echo e($i); ?>" style="display:block;margin-block:1rem .4rem">رمز الحقل أو المرفق أو الشرط</label><input class="form-control" name="deficiencies[<?php echo e($i); ?>][target_key]" id="key-<?php echo e($i); ?>" maxlength="100" <?php if($i===0): echo 'required'; endif; ?>><label for="description-<?php echo e($i); ?>" style="display:block;margin-block:1rem .4rem">وصف واضح للنقص وطريقة استكماله</label><input class="form-control" name="deficiencies[<?php echo e($i); ?>][description]" id="description-<?php echo e($i); ?>" minlength="3" maxlength="500" <?php if($i===0): echo 'required'; endif; ?>></fieldset><?php endfor; ?>
<p>حقول النموذج: <?php echo e(implode('، ',array_column($application->service_snapshot['application_fields']??[],'key')) ?: 'لا توجد'); ?>. المرفقات: <?php echo e(implode('، ',array_column($application->service_snapshot['verification_rules']['documents']??[],'code')) ?: 'لا توجد'); ?>.</p><?php endif; ?>
<?php if($action!=='start'): ?><label for="internal-<?php echo e($action); ?>" style="display:block;margin-block:1rem .4rem">ملاحظات داخلية للمخولين فقط</label><textarea class="form-control" name="internal_notes" id="internal-<?php echo e($action); ?>" maxlength="2000"></textarea><?php endif; ?>
<?php if($action==='approve'): ?><p>يعاد فحص جميع الشروط الإلزامية. لا ينشئ القرار وثيقة أو رقمًا رسميًا.</p><?php endif; ?>
<div style="margin-block-start:1rem"><button class="btn btn-primary" type="submit"><?php echo e($decisionTitle); ?></button></div></form></section>
<?php if($initialIdentity && in_array($action, ['return', 'reject'])): ?></details><?php endif; ?>
<?php endif; ?> <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('resolveReview',$application)): ?>
<?php $__currentLoopData = $application->deficiencies->where('status','awaiting_review'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $deficiency): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<form class="card ops-card" style="padding:1.5rem;margin-block:1rem" method="POST" action="<?php echo e(route('employee.applications.deficiencies.resolve',[$application->id,$deficiency->id])); ?>"><?php echo csrf_field(); ?><input type="hidden" name="expected_version" value="<?php echo e($application->review_version); ?>"><input type="hidden" name="expected_rules_version" value="<?php echo e($application->service->rules_version); ?>"><input type="hidden" name="expected_fingerprint" value="<?php echo e($fingerprint); ?>"><h3>التحقق من استكمال: <?php echo e($deficiency->description); ?></h3><p>رد المواطن: <?php echo e($deficiency->citizen_response); ?></p><label for="resolve-<?php echo e($deficiency->id); ?>" style="display:block;margin-block:1rem .4rem">ملاحظة التحقق الداخلية</label><input class="form-control" name="resolution_note" id="resolve-<?php echo e($deficiency->id); ?>" minlength="3" maxlength="500" required><div style="margin-block-start:1rem"><button class="btn btn-outline">توثيق استكمال النقص</button></div></form>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?> <?php endif; ?>

<?php if(in_array($application->service_code, ['identity-first-issue', 'identity-renewal'], true)
        && $application->identityCardForm
        && in_array($application->status, ['accepted', 'approved'], true)
        && $application->appointments()->whereIn('status', ['booked', 'confirmed', 'completed'])->exists()): ?>
<div class="card ops-card" style="padding:1.5rem;margin-block:1.25rem;border-inline-start:4px solid var(--accent, #00897b);background:rgba(0,137,123,0.03);">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1.25rem;">
        <div>
            <h3 style="margin:0 0 0.4rem;color:#0f3f38;font-size:1.15rem;display:flex;align-items:center;gap:0.5rem;">
                <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/></svg>
                مراجعة ومعاينة وثيقة البطاقة الشخصية
            </h3>
            <p style="margin:0;color:var(--text-muted, #555);font-size:0.92rem;line-height:1.6;">تم اعتماد الطلب وحجز موعد الحضور للمواطن. يمكنك الآن الانتقال إلى صفحة مراجعة ومعاينة وجهي الوثيقة (PVC) والتحقق من صحة واكتمال البيانات قبل الطباعة النهائية.</p>
        </div>
        <div>
            <a href="<?php echo e(route('employee.applications.document-preview', ['application' => $application->id, 'citizen_id' => $application->user_id])); ?>" class="btn btn-primary" style="display:inline-flex;align-items:center;gap:0.5rem;font-size:1rem;font-weight:700;padding:0.75rem 1.5rem;box-shadow:0 2px 6px rgba(0,0,0,0.12);">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                مراجعة الوثيقة
            </a>
        </div>
    </div>
</div>
<?php endif; ?>

<a href="<?php echo e(route('employee.applications.index')); ?>">العودة إلى قائمة المراجعة</a></div></section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.public', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\w3h333\e-issuance\resources\views/employee/reviews/show.blade.php ENDPATH**/ ?>