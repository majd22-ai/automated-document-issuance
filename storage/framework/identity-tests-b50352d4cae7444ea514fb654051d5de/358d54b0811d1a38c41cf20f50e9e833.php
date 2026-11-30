<?php
    $operator = auth()->user();
    $adminTools = $operator->role === 'admin';
    $restricted = \App\Models\NeighborhoodOfficial::residenceOnly($operator);
    $demoRegistry = !$restricted && $operator->can('viewAnyDemoCivilRegistry', \App\Models\User::class);
    $mockRegistry = $adminTools && \App\Services\Registration\MockCivilSystems::enabled();
    $local = app()->environment('local', 'testing');
    $postal = $adminTools && $local && config('postal_network.enabled') && Route::has('admin.postal-network.index');
    $citizenPostal = $operator->role === 'citizen' && \App\Services\Postal\PostalCollections::citizenSimulationEnabled();
    $fingerprint = !$restricted && \App\Services\FingerprintService::canUse($operator);
    if ($demoRegistry || $mockRegistry || $postal || $fingerprint) {
        $tables = \Illuminate\Support\Facades\Schema::getTableListing(null, false);
        $demoRegistry = $demoRegistry && !array_diff(\App\Http\Controllers\SimulationCenterController::DEMO_TABLES, $tables);
        $mockRegistry = $mockRegistry && !array_diff(\App\Services\MockCivilRegistry::TABLES, $tables);
        $postal = $postal && !array_diff(['postal_offices', 'postal_collectors'], $tables);
        $fingerprint = $fingerprint && !array_diff(['identity_card_forms', 'identity_fingerprint_operations'], $tables);
    }
    $simulation = \App\Services\Integrations\LocalCivilRegistryProvider::canSimulate($operator);
    $lostCardAccess = !$restricted && app(\App\Services\LostCardWorkflow::class)->canOperate($operator);
    $activationRegistry = !$restricted && request()->routeIs('employee.accounts.show')
        && \App\Services\Registration\MockCivilSystems::enabled()
        && ($citizen->identity_path ?? null) === 'no_identity' && ($visit->workflow ?? null) === 'linked_mock'
        && is_array(data_get($visit->evidence, 'registration'));
    $verify = !$adminTools && !$restricted && app(\App\Services\Workspace\EmployeeWorkspace::class)->serviceIds($operator, ['can_verify']) !== [];
    $attestations = !$restricted && \App\Services\IdentityAttestations::canUseSimulation($operator);
    $review = request()->routeIs('employee.applications.review') ? ($application ?? null) : null;
    $mockSections = [
        'directory' => 'السجل المدني', 'civil' => 'الأحوال المدنية', 'card' => 'البطاقة الشخصية',
        'birth' => 'سجل المواليد', 'family' => 'الأسرة والقيد العائلي', 'identity' => 'الهوية ومطابقة الوجه',
        'notifications' => 'رموز التحقق والإشعارات', 'documents' => 'الوثائق المدنية الإضافية',
    ];
?>
<?php if($operator->is_active): ?>
<?php $__env->startPush('scripts'); ?>
<script src="<?php echo e(asset('js/operations-tools.js')); ?>?v=<?php echo e(filemtime(public_path('js/operations-tools.js'))); ?>" defer></script>
<?php $__env->stopPush(); ?>
<?php if($fingerprint): ?>
<?php $__env->startPush('styles'); ?>
<link rel="stylesheet" href="<?php echo e(asset('css/simulation-modals.css')); ?>?v=<?php echo e(filemtime(public_path('css/simulation-modals.css'))); ?>">
<?php $__env->stopPush(); ?>
<?php $__env->startPush('scripts'); ?>
<script src="<?php echo e(asset('js/simulation-modals.js')); ?>?v=<?php echo e(filemtime(public_path('js/simulation-modals.js'))); ?>" defer></script>
<?php $__env->stopPush(); ?>
<?php endif; ?>
<button type="button" class="operations-tools-launcher" data-ops-open="home" aria-controls="operations-tools" aria-expanded="false">
    المحاكاة والأنظمة المتكاملة
</button>
<aside id="operations-tools" class="operations-tools" dir="rtl" aria-labelledby="operations-tools-title" hidden>
    <div class="operations-tools-resize" data-ops-resize role="separator" aria-label="عرض لوحة المحاكاة" aria-controls="operations-tools" aria-orientation="vertical" aria-valuemin="0" aria-valuemax="100" aria-valuenow="50" tabindex="0"></div>
    <header class="operations-tools-header">
        <h2 id="operations-tools-title" tabindex="-1">المحاكاة والأنظمة المتكاملة</h2>
        <div>
            <button type="button" class="btn btn-outline" data-ops-size>ملء الشاشة</button>
            <button type="button" class="btn btn-outline" data-ops-close>إغلاق</button>
        </div>
    </header>
    <div class="operations-tools-body">
        <button type="button" class="btn btn-outline" data-ops-back hidden>العودة إلى الأنظمة</button>
        <div data-ops-view="home">
            <h3>أنظمة المحاكاة</h3>
            <div class="operations-tools-grid">
                <?php if($demoRegistry || $mockRegistry): ?>
                    <button type="button" data-ops-view-button="<?php echo e($mockRegistry ? 'mock' : 'demo'); ?>">محاكاة أنظمة الأحوال المدنية</button>
                <?php endif; ?>
                <?php if($demoRegistry && $mockRegistry): ?>
                    <button type="button" data-ops-view-button="demo">السجل المدني التجريبي المستقل</button>
                <?php endif; ?>
                <?php if($postal): ?>
                    <a href="<?php echo e(route('admin.postal-network.index')); ?>" target="_blank" rel="noopener noreferrer">شبكة البريد التجريبية</a>
                <?php endif; ?>
                <?php if($citizenPostal): ?>
                    <button type="button" data-ops-view-button="citizen-postal">مكتب البريد التجريبي</button>
                <?php endif; ?>
                <?php if($fingerprint): ?>
                    <button type="button" data-ops-view-button="fingerprint">محاكاة البصمة وإجراءات البطاقة</button>
                <?php endif; ?>
                <?php if($simulation): ?>
                    <button type="button" data-ops-view-button="civil-check">محاكاة التحقق من السجل المدني</button>
                <?php endif; ?>
                <?php if($lostCardAccess): ?>
                    <?php if(!empty($lostCardCase)): ?>
                        <button type="button" data-ops-view-button="lost-cards">محاكاة الشرطة وصحيفة الثورة</button>
                    <?php else: ?>
                        <a href="<?php echo e(route($operator->role.'.lost-cards.index')); ?>">محاكاة الشرطة وصحيفة الثورة · بلاغات الفقد</a>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if($activationRegistry): ?>
                    <button type="button" data-ops-view-button="activation-registry">مطابقة الأسرة وسجل الميلاد للطلب</button>
                <?php endif; ?>
                <?php if($attestations): ?>
                    <button type="button" data-ops-view-button="attestations">محاكاة إشعارات الجوال <span data-attestation-count aria-label="إشعارات غير مقروءة">0</span></button>
                <?php endif; ?>
            </div>
            <?php if($verify): ?>
                <h3>الأنظمة المتكاملة</h3>
                <div class="operations-tools-grid">
                    <a href="<?php echo e(route('employee.verifications.index')); ?>" target="_blank" rel="noopener noreferrer">التحقق الإلكتروني للطلبات</a>
                </div>
            <?php endif; ?>
            <?php if(!$adminTools && !$verify && !$demoRegistry && !$fingerprint && !$simulation && !$attestations && !$activationRegistry && !$lostCardAccess && !$citizenPostal): ?>
                <p>لا توجد أدوات محاكاة أو تكامل متاحة بصلاحياتك الحالية.</p>
            <?php endif; ?>
        </div>
        <?php if($citizenPostal): ?>
            <?php echo $__env->make('components.demo-postal-panel', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endif; ?>
        <?php if($mockRegistry): ?>
            <section data-ops-view="mock" data-ops-registry="<?php echo e(route('admin.mock-civil-registry.index', [], false)); ?>" hidden>
                <h3>محاكاة أنظمة الأحوال المدنية</h3>
                <div class="operations-tools-grid" aria-label="أنظمة السجل المدني الثمانية">
                    <?php $__currentLoopData = $mockSections; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $title): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <button type="button" data-ops-section="<?php echo e($key); ?>" aria-pressed="false"><?php echo e($title); ?></button>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <p data-ops-status role="status"></p>
                <div data-ops-registry-content></div>
                <div data-ops-notifications hidden>
                    <p>رموز التسجيل تُعالج داخل مسار التسجيل. سجل المواطن لا يعرض رموز التحقق أو حالة محاولة التسجيل الفردية.</p>
                    
                    
                    <?php ($mockWalletCodes = session('mock_wallet_codes', [])); ?>
                    <div style="background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;padding:1rem;margin-block:1rem">
                        <h4 style="margin:0 0 .5rem 0;font-size:.95rem">أكواد شراء المحافظ الإلكترونية (رسائل الجوال التجريبية)</h4>
                        <?php if(empty($mockWalletCodes)): ?>
                            <p style="font-size:.85rem;color:#64748b;margin:0">لم يتم إرسال أكواد دفع حديثة. اضغط "إرسال كود للمحفظة" من نافذة الدفع.</p>
                        <?php else: ?>
                            <ul style="margin:0;padding-inline-start:1.2rem;font-size:.85rem">
                                <?php $__currentLoopData = array_reverse($mockWalletCodes); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mCode): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <li style="margin-bottom:.4rem">
                                        محفظة <strong><?php echo e($mCode['wallet'] === 'jaib' ? 'جيب' : 'جوالي'); ?></strong>:
                                        كود الشراء: <bdi style="font-family:monospace;font-weight:700;color:#0284c7;font-size:1.05rem"><?php echo e($mCode['code']); ?></bdi>
                                        (الهاتف: <?php echo e($mCode['phone']); ?> - المبلغ: <?php echo e($mCode['amount']); ?> - الوقت: <?php echo e($mCode['created_at']); ?>)
                                    </li>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </ul>
                        <?php endif; ?>
                    </div>

                    <?php if($attestations): ?>
                        <button type="button" class="btn btn-outline" data-ops-view-button="attestations">عرض إشعارات المصادقة التجريبية</button>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
        <?php if($demoRegistry): ?>
            <section data-ops-view="demo" hidden>
                <h3 id="demo-registry-title">السجل المدني التجريبي المستقل</h3>
                <?php if($adminTools): ?>
                    <p><a href="<?php echo e(route('admin.demo-civil-registry.index')); ?>" target="_blank" rel="noopener noreferrer">إدارة السجل المستقل</a></p>
                <?php endif; ?>
                <?php echo $__env->make('components.demo-civil-registry-window', ['inline' => true, 'application' => $review, 'suggestedSection' => $registrySuggestedSection ?? null], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </section>
        <?php endif; ?>
        <?php if($simulation): ?>
            <?php echo $__env->make('components.civil-registry-simulation', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endif; ?>
        <?php if($lostCardAccess && !empty($lostCardCase)): ?>
            <?php echo $__env->make('lost-cards.panel', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endif; ?>
        <?php if($fingerprint): ?>
            <section data-ops-view="fingerprint" data-ops-fingerprint="<?php echo e(route('identity-workflow.reception', [], false)); ?>" hidden>
                <h3>استقبال طلبات بصمة الأصابع</h3>
                <p data-ops-fingerprint-status role="status"></p>
                <div data-ops-fingerprint-content></div>
            </section>
        <?php endif; ?>
        <?php if($attestations): ?>
            <?php echo $__env->make('components.mobile-attestation-simulator', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endif; ?>
        <?php if($activationRegistry): ?>
            <section data-ops-view="activation-registry" hidden>
                <h3>مطابقة الأسرة وسجل الميلاد</h3>
                <p>ابحث بالاسم داخل الأسرة المرتبطة بأرقام الوالدين المقدمة، ثم قارن بيانات السجل ببيانات طلب التفعيل.</p>
                <form class="card ops-card" method="post" action="<?php echo e(route('employee.accounts.mock-registry-check', $citizen, false)); ?>" data-ops-activation-check>
                    <?php echo csrf_field(); ?>
                    <label for="ops-activation-name">اسم المواطن في السجل التجريبي
                        <input class="form-control" id="ops-activation-name" name="name" type="search" minlength="2" maxlength="100" autocomplete="off"
                               value="<?php echo e(\Illuminate\Support\Str::before(trim(data_get($visit->evidence, 'registration.name', '')), ' ')); ?>" required>
                    </label>
                    <p><button class="btn btn-primary" type="submit">بحث ومقارنة</button></p>
                    <p data-ops-civil-outcome role="status"></p>
                </form>
                <div data-ops-activation-results></div>
            </section>
        <?php endif; ?>
    </div>
</aside>
<?php endif; ?>
<?php /**PATH C:\Users\w3h333\e-issuance\resources\views/components/operations-tools.blade.php ENDPATH**/ ?>