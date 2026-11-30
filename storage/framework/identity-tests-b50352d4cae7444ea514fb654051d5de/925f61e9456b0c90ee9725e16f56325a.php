<?php $__env->startSection('title', 'الإشعارات - منصة الإصدار الآلي'); ?>
<?php $__env->startSection('content'); ?>
<section class="section"><div class="container"><h1>إشعاراتي</h1><?php echo $__env->make('operations.messages', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><p>غير المقروءة: <?php echo e($unread); ?></p>
<form method="GET"><label for="notification-read-filter">حالة القراءة</label><select class="form-control" id="notification-read-filter" name="read"><option value="">كل الإشعارات</option><option value="unread" <?php if(request('read')==='unread'): echo 'selected'; endif; ?>>غير مقروءة</option><option value="read" <?php if(request('read')==='read'): echo 'selected'; endif; ?>>مقروءة</option></select><button class="btn btn-outline">تصفية</button></form>
<form method="POST" action="<?php echo e(route('citizen.notifications.read-all')); ?>"><?php echo csrf_field(); ?><button class="btn btn-outline">تعليم الكل كمقروء</button></form>
<?php $__empty_1 = true; $__currentLoopData = $notifications; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $notification): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><article class="card" style="padding:1.5rem;margin-block:1rem"><h2><?php echo e(is_string($notification->data['title']??null)?$notification->data['title']:'إشعار في حسابك'); ?></h2><p><?php echo e($notification->read_at?'مقروء':'جديد'); ?> — <?php echo e($notification->created_at->format('Y-m-d H:i')); ?></p><p><?php echo e(is_string($notification->data['body']??null)?$notification->data['body']:''); ?></p>
<div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;">
<?php if($notification->request_id && !$firstIssueRequestIds->has($notification->request_id) && !$notification->document_id): ?>
    
    <button type="button" class="btn btn-primary" data-open-payment-modal="<?php echo e($notification->request_id); ?>">فتح التفاصيل</button>
<?php elseif($notification->request_id || $notification->document_id || isset($notification->data['identity_form_id']) || in_array($notification->data['kind']??'', ['account_status','employee_account','employee_permission','attachment_update'], true)): ?>
    <form method="POST" action="<?php echo e(route('citizen.notifications.open',$notification->id)); ?>" style="display:inline"><?php echo csrf_field(); ?><button class="btn btn-primary">فتح التفاصيل</button></form>
<?php endif; ?>
<?php if(!$notification->read_at): ?><form method="POST" action="<?php echo e(route('citizen.notifications.read',$notification->id)); ?>" style="display:inline"><?php echo csrf_field(); ?><button class="btn btn-outline">تعليم كمقروء</button></form><?php endif; ?>
</div>
</article><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><p>لا توجد إشعارات مطابقة في حسابك.</p><?php endif; ?><?php echo e($notifications->links()); ?></div></section>
<?php if($issuedCard): ?>
    <dialog id="issued-identity-card" aria-labelledby="issued-identity-title"
            style="width:min(32rem,calc(100vw - 2rem));padding:1.5rem;border:1px solid #b5cbd2;border-radius:.65rem">
        <h2 id="issued-identity-title">تم إصدار بطاقتك بنجاح</h2>
        <p>رقم البطاقة <bdi><?php echo e($issuedCard->document_number); ?></bdi></p>
        <a class="btn btn-primary" href="<?php echo e(route('citizen.documents.identity-card.pdf', $issuedCard)); ?>">تنزيل البطاقة PDF</a>
        <a class="btn btn-outline" href="<?php echo e(route('citizen.notifications.index')); ?>" autofocus>إغلاق</a>
    </dialog>
    <script>
        const issuedIdentityCard = document.getElementById('issued-identity-card');
        issuedIdentityCard.showModal();
        issuedIdentityCard.addEventListener('close', () => {
            const url = new URL(location.href);
            url.searchParams.delete('card');
            history.replaceState(history.state, '', url);
        });
    </script>
<?php endif; ?>
<?php if($visitApplication): ?>
    <dialog id="identity-visit-details" aria-labelledby="identity-visit-title"
            style="width:min(38rem,calc(100vw - 2rem));max-height:calc(100dvh - 2rem);padding:1.5rem;border:1px solid #b5cbd2;border-radius:.65rem">
        <h2 id="identity-visit-title">موعد الحضور لاستكمال إصدار البطاقة</h2>
        <p>مرجع الطلب <bdi><?php echo e($visitApplication->reference); ?></bdi></p>
        <?php if($visit): ?>
            <dl>
                <dt>تاريخ ووقت الحضور</dt><dd><bdi><?php echo e($visit->starts_at->setTimezone(config('operations.timezone'))->format('Y-m-d H:i')); ?></bdi></dd>
                <dt>مركز الحضور</dt><dd><?php echo e($visit->center); ?></dd>
            </dl>
            <ol>
                <li>راجع مصلحة الأحوال المدنية في الموعد المحدد وأحضر أصول الوثائق.</li>
                <li>أجرِ فحص الدم داخل المصلحة وسلّم النتيجة إلى الموظف المختص.</li>
                <li>سجّل بصمات الأصابع والوجه على أجهزة الأحوال المدنية.</li>
                <li>استلم بطاقتك بعد اعتمادها وإصدارها، ثم غادر المركز.</li>
            </ol>
        <?php else: ?>
            <p>بانتظار تحديد موعد الحضور. تابع إشعاراتك للحصول على الموعد.</p>
        <?php endif; ?>
        <a class="btn btn-outline" href="<?php echo e(route('citizen.notifications.index')); ?>" autofocus>إغلاق</a>
    </dialog>
    <script>
        const identityVisit = document.getElementById('identity-visit-details');
        identityVisit.showModal();
        identityVisit.addEventListener('close', () => {
            const url = new URL(location.href);
            url.searchParams.delete('visit');
            history.replaceState(history.state, '', url);
        });
    </script>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.public', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\w3h333\e-issuance\resources\views/citizen/notifications/index.blade.php ENDPATH**/ ?>