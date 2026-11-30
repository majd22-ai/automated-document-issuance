
<?php $__env->startSection('title','حسابي وطلباتي'); ?>
<?php $__env->startSection('content'); ?>
<?php if (isset($component)) { $__componentOriginal4ece04ba82a3107b18841f809b371108 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4ece04ba82a3107b18841f809b371108 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.workspace-dashboard','data' => ['dashboardRole' => 'citizen']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('workspace-dashboard'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['dashboard-role' => 'citizen']); ?>
<?php if (isset($component)) { $__componentOriginal38bbf5867e9efa7ce8cfd64600cef4ad = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal38bbf5867e9efa7ce8cfd64600cef4ad = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.workspace-heading','data' => ['title' => 'مرحبًا، '.e(explode(' ', trim(auth()->user()->name))[0]).'','roleLabel' => 'مساحة المواطن','description' => 'تابع معاملاتك واستكمل المطلوب منك من مكان واحد.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('workspace-heading'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'مرحبًا، '.e(explode(' ', trim(auth()->user()->name))[0]).'','role-label' => 'مساحة المواطن','description' => 'تابع معاملاتك واستكمل المطلوب منك من مكان واحد.']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal38bbf5867e9efa7ce8cfd64600cef4ad)): ?>
<?php $attributes = $__attributesOriginal38bbf5867e9efa7ce8cfd64600cef4ad; ?>
<?php unset($__attributesOriginal38bbf5867e9efa7ce8cfd64600cef4ad); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal38bbf5867e9efa7ce8cfd64600cef4ad)): ?>
<?php $component = $__componentOriginal38bbf5867e9efa7ce8cfd64600cef4ad; ?>
<?php unset($__componentOriginal38bbf5867e9efa7ce8cfd64600cef4ad); ?>
<?php endif; ?>
<?php echo $__env->make('operations.messages', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<article class="card ops-card workspace-notice"><h2>حالة حسابك</h2><p><?php echo e(auth()->user()->accountStatusLabel()); ?></p><?php if(!auth()->user()->hasActivatedIdentity()): ?><p>اختر «تفعيل حسابي» من قائمة الحساب لاستكمال الإجراء المناسب لحالة هويتك.</p><?php endif; ?></article>
<?php if (isset($component)) { $__componentOriginal4bba161a804d71e56b2c1a6cf3dcaf7a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4bba161a804d71e56b2c1a6cf3dcaf7a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.workspace-quick-links','data' => ['title' => 'خدمات حسابي','items' => [
    ['label' => 'طلباتي', 'description' => 'متابعة الحالات واستكمال النواقص.', 'route' => 'citizen.applications.index'],
    ['label' => 'بياناتي', 'description' => 'مراجعة بيانات الحساب المسجلة.', 'route' => 'citizen.data'],
    ['label' => 'مواعيدي', 'description' => 'عرض المواعيد والحجوزات الخاصة بك.', 'route' => 'citizen.appointments.index'],
    ['label' => 'وثائقي', 'description' => 'استعراض الوثائق المسجلة لحسابك.', 'route' => 'citizen.documents.index'],
    ['label' => 'الإشعارات', 'description' => 'متابعة التحديثات المرتبطة بطلباتك.', 'route' => 'citizen.notifications.index'],
    ['label' => 'تفعيل الحساب', 'description' => 'عرض حالة التفعيل والإجراء المناسب.', 'route' => 'citizen.account.status'],
]]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('workspace-quick-links'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'خدمات حسابي','items' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute([
    ['label' => 'طلباتي', 'description' => 'متابعة الحالات واستكمال النواقص.', 'route' => 'citizen.applications.index'],
    ['label' => 'بياناتي', 'description' => 'مراجعة بيانات الحساب المسجلة.', 'route' => 'citizen.data'],
    ['label' => 'مواعيدي', 'description' => 'عرض المواعيد والحجوزات الخاصة بك.', 'route' => 'citizen.appointments.index'],
    ['label' => 'وثائقي', 'description' => 'استعراض الوثائق المسجلة لحسابك.', 'route' => 'citizen.documents.index'],
    ['label' => 'الإشعارات', 'description' => 'متابعة التحديثات المرتبطة بطلباتك.', 'route' => 'citizen.notifications.index'],
    ['label' => 'تفعيل الحساب', 'description' => 'عرض حالة التفعيل والإجراء المناسب.', 'route' => 'citizen.account.status'],
])]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal4bba161a804d71e56b2c1a6cf3dcaf7a)): ?>
<?php $attributes = $__attributesOriginal4bba161a804d71e56b2c1a6cf3dcaf7a; ?>
<?php unset($__attributesOriginal4bba161a804d71e56b2c1a6cf3dcaf7a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal4bba161a804d71e56b2c1a6cf3dcaf7a)): ?>
<?php $component = $__componentOriginal4bba161a804d71e56b2c1a6cf3dcaf7a; ?>
<?php unset($__componentOriginal4bba161a804d71e56b2c1a6cf3dcaf7a); ?>
<?php endif; ?>
<div class="ops-grid" aria-label="ملخص حسابي"><?php $__currentLoopData = $metrics; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label=>$value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><article class="ops-metric"><strong><?php echo e($value); ?></strong><p><?php echo e($label); ?></p></article><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
<article class="card ops-card"><h2>أحدث معاملاتي</h2><p class="ops-help">ابدأ بالطلبات التي تحتاج استكمال بيانات أو مستندات.</p><div class="ops-table-wrap"><table><thead><tr><th>المرجع الداخلي</th><th>الحالة</th><th>الإجراء</th></tr></thead><tbody><?php $__empty_1 = true; $__currentLoopData = $recentApplications; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $application): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr><td><?php echo e($application->reference); ?></td><td><span class="ops-status"><?php echo e($application->statusLabel()); ?></span></td><td>
<?php if($application->service_code === 'identity-first-issue'): ?>
    <?php if($application->status === 'requires_correction' && $application->identityCardForm): ?>
        <a href="<?php echo e(route('citizen.identity-card.show', $application->identityCardForm)); ?>">استكمال الاستمارة</a>
    <?php else: ?>
        <a href="<?php echo e(route('citizen.notifications.index')); ?>">الإشعارات</a>
    <?php endif; ?>
<?php elseif($application->status==='requires_correction'): ?>
    <a href="<?php echo e(route('citizen.applications.show',$application->id)); ?>">استكمال المطلوب</a>
<?php else: ?>
    <button type="button" class="btn btn-outline" style="font-size:.82rem;padding:.25rem .6rem;" data-open-payment-modal="<?php echo e($application->id); ?>">تفاصيل الطلب</button>
<?php endif; ?>
</td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="3" class="ops-empty">لم تقدم طلبات بعد. اختر خدمة من قائمة الحساب وراجع متطلباتها قبل البدء.</td></tr><?php endif; ?></tbody></table></div></article>
<article class="card ops-card"><h2>خطوات إنجاز معاملتك</h2><ol class="workspace-steps"><li>راجع بيانات حسابك ومتطلبات الخدمة.</li><li>عبئ الطلب وأرفق المستندات ثم أرسله.</li><li>تابع الإشعارات لاستكمال أي نواقص أو موعد مطلوب.</li></ol><p class="ops-help">الوثائق الداخلية التجريبية لا تعد وثائق حكومية نافذة.</p></article>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal4ece04ba82a3107b18841f809b371108)): ?>
<?php $attributes = $__attributesOriginal4ece04ba82a3107b18841f809b371108; ?>
<?php unset($__attributesOriginal4ece04ba82a3107b18841f809b371108); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal4ece04ba82a3107b18841f809b371108)): ?>
<?php $component = $__componentOriginal4ece04ba82a3107b18841f809b371108; ?>
<?php unset($__componentOriginal4ece04ba82a3107b18841f809b371108); ?>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.public', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\w3h333\e-issuance\resources\views/citizen/dashboard.blade.php ENDPATH**/ ?>