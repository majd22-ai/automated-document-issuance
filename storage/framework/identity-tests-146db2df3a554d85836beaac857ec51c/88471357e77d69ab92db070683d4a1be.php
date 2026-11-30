<?php
  $operationsWorkspace = auth()->check() && in_array(auth()->user()->role, ['admin','employee'], true) && request()->routeIs('admin.*','employee.*','profile.*','identity-workflow.*','simulation.identity-attestations.*');
  $citizenSimulation = auth()->user()?->role === 'citizen' && \App\Services\Postal\PostalCollections::citizenSimulationEnabled();
?>
 <!DOCTYPE html>
<html lang="ar" dir="rtl" translate="no" class="notranslate">
<head>
  <meta charset="UTF-8">
  <meta name="google" content="notranslate">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">

  <title><?php echo $__env->yieldContent('title', 'منصة الإصدار الآلي للوثائق الرسمية'); ?></title>

  <?php if(request()->routeIs('home')): ?>
    <?php if (isset($component)) { $__componentOriginal867cbf953e7a62a02abb0e8c242edad6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal867cbf953e7a62a02abb0e8c242edad6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.image-preload','data' => ['src' => 'assets/images/banner/platform-interior.webp','sizes' => '(max-width:1200px) 46vw, 560px','media' => '(min-width:901px)']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('image-preload'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['src' => 'assets/images/banner/platform-interior.webp','sizes' => '(max-width:1200px) 46vw, 560px','media' => '(min-width:901px)']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal867cbf953e7a62a02abb0e8c242edad6)): ?>
<?php $attributes = $__attributesOriginal867cbf953e7a62a02abb0e8c242edad6; ?>
<?php unset($__attributesOriginal867cbf953e7a62a02abb0e8c242edad6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal867cbf953e7a62a02abb0e8c242edad6)): ?>
<?php $component = $__componentOriginal867cbf953e7a62a02abb0e8c242edad6; ?>
<?php unset($__componentOriginal867cbf953e7a62a02abb0e8c242edad6); ?>
<?php endif; ?>
    <?php if (isset($component)) { $__componentOriginal867cbf953e7a62a02abb0e8c242edad6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal867cbf953e7a62a02abb0e8c242edad6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.image-preload','data' => ['src' => 'assets/images/banner/header-left.webp','sizes' => '260px','media' => '(max-width:640px)']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('image-preload'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['src' => 'assets/images/banner/header-left.webp','sizes' => '260px','media' => '(max-width:640px)']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal867cbf953e7a62a02abb0e8c242edad6)): ?>
<?php $attributes = $__attributesOriginal867cbf953e7a62a02abb0e8c242edad6; ?>
<?php unset($__attributesOriginal867cbf953e7a62a02abb0e8c242edad6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal867cbf953e7a62a02abb0e8c242edad6)): ?>
<?php $component = $__componentOriginal867cbf953e7a62a02abb0e8c242edad6; ?>
<?php unset($__componentOriginal867cbf953e7a62a02abb0e8c242edad6); ?>
<?php endif; ?>
  <?php else: ?>
    <?php
      $preloadDocument = match(request()->route()?->getName()) {
        'services.identity' => 'assets/images/services/identity-document.webp',
        'services.passports' => 'assets/images/services/yemeni-passport.webp',
        'services.driving-licenses' => 'assets/images/services/driving-license.webp',
        default => null,
      };
    ?>
    <?php if($preloadDocument): ?><?php if (isset($component)) { $__componentOriginal867cbf953e7a62a02abb0e8c242edad6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal867cbf953e7a62a02abb0e8c242edad6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.image-preload','data' => ['src' => $preloadDocument,'sizes' => '(max-width:640px) 100vw, 65vw']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('image-preload'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['src' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($preloadDocument),'sizes' => '(max-width:640px) 100vw, 65vw']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal867cbf953e7a62a02abb0e8c242edad6)): ?>
<?php $attributes = $__attributesOriginal867cbf953e7a62a02abb0e8c242edad6; ?>
<?php unset($__attributesOriginal867cbf953e7a62a02abb0e8c242edad6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal867cbf953e7a62a02abb0e8c242edad6)): ?>
<?php $component = $__componentOriginal867cbf953e7a62a02abb0e8c242edad6; ?>
<?php unset($__componentOriginal867cbf953e7a62a02abb0e8c242edad6); ?>
<?php endif; ?><?php endif; ?>
  <?php endif; ?>

  <?php echo app('Illuminate\Foundation\Vite')([
    'resources/css/design-system.css',
    'resources/css/citizen.css',
    'resources/js/app.js'
  ]); ?>

  <link rel="stylesheet"
        href="<?php echo e(asset('css/portal-theme.css')); ?>?v=<?php echo e(filemtime(public_path('css/portal-theme.css'))); ?>">

  <script src="<?php echo e(asset('js/portal-theme.js')); ?>?v=<?php echo e(filemtime(public_path('js/portal-theme.js'))); ?>"
          defer></script>

  <?php if(auth()->guard()->check()): ?>
    <link rel="stylesheet" href="<?php echo e(asset('css/notification-toast.css')); ?>?v=<?php echo e(filemtime(public_path('css/notification-toast.css'))); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/mock-wallet-payment.css')); ?>?v=<?php echo e(filemtime(public_path('css/mock-wallet-payment.css'))); ?>">
    <script src="<?php echo e(asset('js/mock-wallet-payment.js')); ?>?v=<?php echo e(filemtime(public_path('js/mock-wallet-payment.js'))); ?>" defer></script>
  <?php endif; ?>
  <?php echo $__env->yieldPushContent('styles'); ?>
  <?php if($operationsWorkspace || request()->routeIs('citizen.dashboard')): ?>
  <link rel="stylesheet" href="<?php echo e(asset('css/operations-workspace.css')); ?>?v=<?php echo e(filemtime(public_path('css/operations-workspace.css'))); ?>">
  <?php endif; ?>
  <?php if($operationsWorkspace || $citizenSimulation): ?>
    <link rel="stylesheet" href="<?php echo e(asset('css/operations-tools.css')); ?>?v=<?php echo e(filemtime(public_path('css/operations-tools.css'))); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/identity-workflow.css')); ?>?v=<?php echo e(filemtime(public_path('css/identity-workflow.css'))); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/demo-civil-registry.css')); ?>?v=<?php echo e(filemtime(public_path('css/demo-civil-registry.css'))); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/identity-attestation.css')); ?>?v=<?php echo e(filemtime(public_path('css/identity-attestation.css'))); ?>">
  <?php endif; ?>
  <link rel="stylesheet" href="<?php echo e(asset('css/service-banner.css')); ?>?v=<?php echo e(filemtime(public_path('css/service-banner.css'))); ?>">
  <link rel="stylesheet" href="<?php echo e(asset('css/icons.css')); ?>?v=<?php echo e(filemtime(public_path('css/icons.css'))); ?>">
</head>

<body class="<?php echo e(request()->routeIs('home') ? 'gov-home-page' : 'gov-inner-page'); ?>">
  <?php
    $bannerRoute = request()->routeIs('register.*') ? 'register' : request()->route()?->getName();
    $preservePageBanner = request()->routeIs('home', 'services.identity.*', 'services.passports.*', 'services.driving-licenses.*', 'services.civil-registry.*', 'services.catalog.show');
    $serviceBanner = match ($bannerRoute) {
      'services.identity' => [
        'title' => 'خدمات البطاقة الشخصية', 'subtitle' => 'إصدار الهوية الشخصية وتجديدها واستبدالها',
        'agency' => 'assets/images/banner/civil-registry-logo.webp', 'agencyAlt' => 'شعار مصلحة الأحوال المدنية والسجل المدني',
        'agencyWidth' => 1080, 'agencyHeight' => 1092,
        'document' => 'assets/images/services/identity-document.webp', 'documentAlt' => 'صورة البطاقة الشخصية اليمنية',
        'documentWidth' => 1200, 'documentHeight' => 670,
      ],
      'services.passports' => [
        'title' => 'خدمات جواز السفر', 'subtitle' => 'خدمات إصدار جواز السفر اليمني وتجديده',
        'agency' => 'assets/images/services/passports-logo.webp', 'agencyAlt' => 'شعار مصلحة الهجرة والجوازات والجنسية',
        'agencyWidth' => 600, 'agencyHeight' => 600,
        'document' => 'assets/images/services/yemeni-passport.webp', 'documentAlt' => 'صورة جواز سفر الجمهورية اليمنية',
        'documentWidth' => 1200, 'documentHeight' => 896,
      ],
      'services.driving-licenses' => [
        'title' => 'خدمات رخصة القيادة', 'subtitle' => 'خدمات إصدار رخصة القيادة اليمنية وتجديدها',
        'agency' => 'assets/images/services/traffic-logo.webp', 'agencyAlt' => 'شعار الإدارة العامة للمرور',
        'agencyWidth' => 423, 'agencyHeight' => 405,
        'document' => 'assets/images/services/driving-license.webp', 'documentAlt' => 'صورة رخصة قيادة يمنية',
        'documentWidth' => 1200, 'documentHeight' => 670,
      ],
      'appointments.book', 'inquiry.reference', 'inquiry.mine', 'login', 'register' => [
        'title' => match ($bannerRoute) {
          'appointments.book' => 'خدمات المواعيد',
          'inquiry.mine' => 'الاستعلام عن جميع طلباتي',
          'login' => 'تسجيل الدخول',
          'register' => 'التسجيل لأول مرة',
          default => 'الاستعلام عن حالة الطلب',
        },
        'subtitle' => match ($bannerRoute) {
          'appointments.book' => 'حجز المواعيد لمراجعة المركز واستكمال إجراءات الخدمة',
          'login' => 'سجّل الدخول إلى حسابك للوصول إلى خدمات المنصة ومتابعة طلباتك',
          'register' => 'أنشئ حسابك للاستفادة من خدمات المنصة وتقديم طلباتك إلكترونيًا',
          default => 'الاستعلام عن الطلبات ومتابعة مراحل إنجاز المعاملات',
        },
        'agency' => 'assets/images/banner/moi-logo.webp', 'agencyAlt' => 'شعار وزارة الداخلية',
        'agencyWidth' => 1188, 'agencyHeight' => 1600,
        'document' => 'assets/images/banner/unified-issuance-building.webp', 'documentAlt' => 'مبنى مجمع الإصدار الآلي الموحد',
        'documentWidth' => 1600, 'documentHeight' => 1200,
      ],
      default => $preservePageBanner ? null : [
        'title' => trim(explode(' - ', strip_tags($__env->yieldContent('title', 'منصة الإصدار الآلي للوثائق الرسمية')))[0]),
        'subtitle' => $operationsWorkspace
          ? (auth()->user()->role === 'admin' ? 'مساحة الإدارة والرقابة — إدارة خدمات المنصة ومتابعة المعاملات' : 'مساحة الموظف المختص — معالجة الطلبات ومتابعة إجراءات الخدمات')
          : 'خدمات منصة الإصدار الآلي للوثائق الرسمية ومتابعة الطلبات',
        'agency' => 'assets/images/banner/moi-logo.webp', 'agencyAlt' => 'شعار وزارة الداخلية',
        'document' => 'assets/images/banner/unified-issuance-building.webp', 'documentAlt' => 'مبنى مجمع الإصدار الآلي الموحد',
      ],
    };
  ?>
  <?php if($serviceBanner): ?>
    <?php echo $__env->make('components.service-banner', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  <?php else: ?>
    <?php echo $__env->make('components.page-banner', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  <?php endif; ?>
  <?php echo $__env->make('components.public-header', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

  <main id="main-content"
        class="<?php echo e(request()->routeIs('login', 'register', 'register.*', 'password.*') ? 'auth-page-wrapper' : ''); ?>">
    <?php if($operationsWorkspace): ?>
    <div class="ops-shell">
      <?php echo $__env->make('components.operations-sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
      <?php echo $__env->make('components.operations-tools', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
      <div class="ops-content">
        <div class="ops-location"><a href="<?php echo e(route(auth()->user()->role.'.dashboard')); ?>"><?php echo e(auth()->user()->role === 'admin' ? 'مساحة الإدارة' : 'مساحة الموظف'); ?></a><span aria-hidden="true">/</span><span><?php echo $__env->yieldContent('title'); ?></span></div>
        <?php echo $__env->yieldContent('content'); ?>
      </div>
    </div>
    <?php else: ?>
      <?php if($citizenSimulation): ?>
        <?php echo $__env->make('components.operations-tools', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
      <?php endif; ?>
      <?php echo $__env->yieldContent('content'); ?>
    <?php endif; ?>
  </main>

  <?php echo $__env->make('components.public-footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

  <?php echo $__env->yieldPushContent('scripts'); ?>
  <?php if($operationsWorkspace): ?>
    <script src="<?php echo e(asset('js/portrait-copy.js')); ?>?v=<?php echo e(filemtime(public_path('js/portrait-copy.js'))); ?>" defer></script>
  <?php endif; ?>
  <?php if($operationsWorkspace): ?><script src="<?php echo e(asset('js/operations-workspace.js')); ?>?v=<?php echo e(filemtime(public_path('js/operations-workspace.js'))); ?>" defer></script><?php endif; ?>
  <?php if(auth()->guard()->check()): ?>
    <div class="notification-toast" data-notification-toast hidden>
      <p data-toast-title></p>
      <a class="btn btn-outline" href="<?php echo e(route(auth()->user()->role.'.notifications.index')); ?>">عرض الإشعارات</a>
    </div>
    <span class="notification-toast-announcement" data-toast-announcer role="status"></span>
    <script src="<?php echo e(asset('js/notification-count.js')); ?>?v=<?php echo e(filemtime(public_path('js/notification-count.js'))); ?>"
            data-count-url="<?php echo e(route('notifications.unread-count')); ?>" data-notification-account="<?php echo e(auth()->user()->id); ?>"
            data-notification-start="<?php echo e(now()->timestamp); ?>" defer></script>
  <?php endif; ?>

  
  <?php if(auth()->guard()->check()): ?>
  <?php if(auth()->user()->isBirthCertificatePath()): ?>
  <div id="bc-restrict-modal" role="dialog" aria-modal="true" aria-labelledby="bc-restrict-title" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.55);align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:12px;max-width:440px;width:90%;padding:2rem;text-align:center;position:relative;direction:rtl;">
      <div style="font-size:2.5rem;margin-bottom:.75rem;">&#x1F512;</div>
      <h2 id="bc-restrict-title" style="font-size:1.2rem;font-weight:700;margin-bottom:.75rem;color:#1a1a2e;">&#x627;&#x644;&#x62E;&#x62F;&#x645;&#x629; &#x63A;&#x64A;&#x631; &#x645;&#x62A;&#x627;&#x62D;&#x629;</h2>
      <p style="color:#444;line-height:1.7;margin-bottom:1.5rem;">&#x64A;&#x62C;&#x628; &#x639;&#x644;&#x64A;&#x643; <strong>&#x625;&#x635;&#x62F;&#x627;&#x631; &#x628;&#x637;&#x627;&#x642;&#x629; &#x634;&#x62E;&#x635;&#x64A;&#x629;</strong> &#x623;&#x648;&#x644;&#x627;&#x64B; &#x644;&#x62A;&#x643;&#x648;&#x646; &#x628;&#x642;&#x64A;&#x629; &#x627;&#x644;&#x62E;&#x62F;&#x645;&#x627;&#x62A; &#x645;&#x62A;&#x627;&#x62D;&#x629; &#x644;&#x643;.<br>&#x64A;&#x645;&#x643;&#x646;&#x643; &#x62D;&#x627;&#x644;&#x64A;&#x64B;&#x627; &#x62A;&#x642;&#x62F;&#x64A;&#x645; &#x637;&#x644;&#x628; &#x625;&#x635;&#x62F;&#x627;&#x631; &#x628;&#x637;&#x627;&#x642;&#x629; &#x634;&#x62E;&#x635;&#x64A;&#x629; &#x623;&#x648; &#x625;&#x635;&#x62F;&#x627;&#x631; &#x634;&#x647;&#x627;&#x62F;&#x629; &#x645;&#x64A;&#x644;&#x627;&#x62F; &#x641;&#x642;&#x637;.</p>
      <div style="display:flex;gap:.75rem;justify-content:center;flex-wrap:wrap;">
        <a href="<?php echo e(route('services.catalog', 'identity-first-issue')); ?>" style="background:#1a6cad;color:#fff;padding:.6rem 1.4rem;border-radius:8px;text-decoration:none;font-weight:600;">&#x625;&#x635;&#x62F;&#x627;&#x631; &#x628;&#x637;&#x627;&#x642;&#x629; &#x634;&#x62E;&#x635;&#x64A;&#x629;</a>
        <button onclick="document.getElementById('bc-restrict-modal').style.display='none'" style="background:#eee;color:#333;padding:.6rem 1.4rem;border-radius:8px;border:none;cursor:pointer;font-weight:600;">&#x625;&#x63A;&#x644;&#x627;&#x642;</button>
      </div>
    </div>
  </div>
  <script>
  (function () {
    var ALLOWED_CODES = ['identity-first-issue', 'birth-certificate-first-issue'];
    var modal = document.getElementById('bc-restrict-modal');
    function isRestricted(href) {
      if (!href || href === '#') return false;
      var m = href.match(/\/services\/catalog\/([^?#\/]+)/);
      if (m) return ALLOWED_CODES.indexOf(m[1]) === -1;
      if (/\/services\/(passports|driving-licenses)(\/|$)/.test(href)) return true;
      if (/\/services\/identity\/(renewal|lost-replacement)/.test(href)) return true;
      return false;
    }
    document.addEventListener('click', function (e) {
      var a = e.target.closest('a[href]');
      if (!a) return;
      if (isRestricted(a.getAttribute('href'))) { e.preventDefault(); modal.style.display = 'flex'; }
    });
    modal.addEventListener('click', function (e) { if (e.target === modal) modal.style.display = 'none'; });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') modal.style.display = 'none'; });
  })();
  </script>
  <?php endif; ?>
  <?php endif; ?>
</body>
</html>
<?php /**PATH C:\Users\w3h333\e-issuance\resources\views/layouts/public.blade.php ENDPATH**/ ?>