<?php
  $operator = auth()->user();
  $adminWorkspace = $operator->role === 'admin';
  $navigation = [];
  if ($adminWorkspace) {
    $navigation = [
      ['نظرة عامة','admin.dashboard','admin.dashboard'],
      ['المستخدمون','admin.users.index','admin.users.*'],
      ['عُقّال الحارات','admin.neighborhood-officials.index','admin.neighborhood-officials.*'],
      ['الموظفون','admin.employees.index','admin.employees.*'],
      ['صلاحيات الخدمات','admin.review-permissions.index','admin.review-permissions.*'],
      ['الخدمات والمتطلبات','admin.services.index','admin.services.*'],
      ['التقارير والإحصاءات','admin.reports.index','admin.reports.*'],
      ['عمليات الدفع التجريبية','admin.mock-payments.index','admin.mock-payments.*'],
      ['سجل العمليات','admin.audit-logs.index','admin.audit-logs.*'],
    ];
  } else {
    $navigation = array_map(fn($item)=>[$item['label'],$item['route'],$item['pattern']], array_filter(
      app(\App\Services\Workspace\EmployeeWorkspace::class)->modules($operator),
      fn ($item) => $item['key'] !== 'verification'
    ));
  }
  if (\App\Models\NeighborhoodOfficial::residenceOnly($operator)) $navigation = array_values(array_filter($navigation, fn ($item) => in_array($item[1], ['employee.dashboard','employee.notifications.index','employee.neighborhood-attestations.index'], true)));
?>
<aside class="ops-sidebar" aria-label="التنقل داخل مساحة العمل">
  <div class="ops-sidebar-identity"><span class="ops-role"><?php echo e($adminWorkspace ? 'الإدارة والرقابة' : 'الموظف المختص'); ?></span><strong><?php echo e($operator->name); ?></strong><small>اختر القسم للوصول إلى إجراءاته</small></div>
  <button class="workspace-menu-title" type="button" aria-controls="ops-navigation" aria-expanded="true" data-workspace-menu>أقسام مساحة العمل <span aria-hidden="true">☰</span></button>
  <nav id="ops-navigation" aria-label="أقسام مساحة العمل">
    <?php $__currentLoopData = $navigation; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label,$destination,$pattern]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <a href="<?php echo e(route($destination)); ?>" class="<?php echo e(request()->routeIs(...explode(',', $pattern)) ? 'is-current' : ''); ?>" <?php if(request()->routeIs(...explode(',', $pattern))): ?> aria-current="page" <?php endif; ?>><?php echo e($label); ?></a>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

  </nav>
</aside>
<?php /**PATH C:\Users\w3h333\e-issuance\resources\views/components/operations-sidebar.blade.php ENDPATH**/ ?>