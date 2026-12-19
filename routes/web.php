<?php

use App\Http\Controllers\AdminGovernmentServiceController;
use App\Http\Controllers\ResidenceLocationController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\ApplicationReviewController;
use App\Http\Controllers\ApplicationTrackingController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BirthCertificateController;
use App\Http\Controllers\CitizenAccountController;
use App\Http\Controllers\CitizenAttachmentController;
use App\Http\Controllers\CitizenDataController;
use App\Http\Controllers\CitizenNotificationController;
use App\Http\Controllers\CivilRegistrySimulationController;
use App\Http\Controllers\DemoCivilRegistryController;
use App\Http\Controllers\DocumentIssuanceController;
use App\Http\Controllers\DrivingLicenseFormController;
use App\Http\Controllers\DrivingLicenseDraftController;
use App\Http\Controllers\DrivingLicenseTestController;
use App\Http\Controllers\PaymentReceiptController;
use App\Http\Controllers\ElectronicVerificationController;
use App\Http\Controllers\EmployeeManagementController;
use App\Http\Controllers\EmployeeNotificationController;
use App\Http\Controllers\EmployeePasswordController;
use App\Http\Controllers\GovernmentServiceController;
use App\Http\Controllers\IdentityAttestationController;
use App\Http\Controllers\IdentityCardFormController;
use App\Http\Controllers\IdentityDocumentPreviewController;
use App\Http\Controllers\IdentityWorkflowController;
use App\Http\Controllers\LocalPasswordRecoveryController;
use App\Http\Controllers\NeighborhoodAttestationController;
use App\Http\Controllers\NeighborhoodOfficialController;
use App\Http\Controllers\OperationalReportController;
use App\Http\Controllers\AdminMockPaymentController;
use App\Http\Controllers\MockWalletPaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\RequestOperationsController;
use App\Http\Controllers\ReviewPermissionController;
use App\Http\Controllers\ServiceRequestController;
use App\Http\Middleware\EnsureCitizenDataIsComplete;
use App\Services\Registration\LocalPasswordRecovery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Route;

Route::middleware(\App\Http\Middleware\EnsurePostalNetworkEnabled::class)->group(function () {
    Route::get('/postal/login', [\App\Http\Controllers\PostalAuthController::class, 'loginForm'])->name('postal.login');
    Route::post('/postal/login', [\App\Http\Controllers\PostalAuthController::class, 'login'])->middleware('throttle:postal-login')->name('postal.login.store');
    Route::middleware(\App\Http\Middleware\AuthenticatePostalCollector::class)->group(function () {
        Route::get('/postal', [\App\Http\Controllers\PostalAuthController::class, 'home'])->name('postal.home');
        Route::get('/postal/collections', [\App\Http\Controllers\PostalCollectionController::class, 'show'])->middleware('throttle:30,1')->name('postal.collections.show');
        Route::post('/postal/collections', [\App\Http\Controllers\PostalCollectionController::class, 'collect'])->middleware('throttle:20,1')->name('postal.collections.store');
        Route::post('/postal/logout', [\App\Http\Controllers\PostalAuthController::class, 'logout'])->name('postal.logout');
    });
    Route::middleware(['auth:web', 'role:admin'])->prefix('admin/postal-network')->name('admin.postal-network.')->group(function () {
        Route::get('/', [\App\Http\Controllers\PostalNetworkController::class, 'index'])->name('index');
        Route::post('/offices', [\App\Http\Controllers\PostalNetworkController::class, 'saveOffice'])->middleware('throttle:30,1')->name('offices.store');
        Route::patch('/offices/{officeId}', [\App\Http\Controllers\PostalNetworkController::class, 'saveOffice'])->whereNumber('officeId')->middleware('throttle:30,1')->name('offices.update');
        Route::post('/collectors', [\App\Http\Controllers\PostalNetworkController::class, 'saveCollector'])->middleware('throttle:30,1')->name('collectors.store');
        Route::patch('/collectors/{collectorId}', [\App\Http\Controllers\PostalNetworkController::class, 'saveCollector'])->whereNumber('collectorId')->middleware('throttle:30,1')->name('collectors.update');
    });
});

Route::post('/integrations/civil-registry-demo', [CivilRegistrySimulationController::class, 'preview'])
    ->middleware(['auth', 'role:admin,employee', 'throttle:30,1'])
    ->name('integrations.civil-registry-demo.run');
Route::get('/integrations/civil-registry-demo', [CivilRegistrySimulationController::class, 'preview'])
    ->middleware(['auth', 'role:admin,employee'])
    ->name('integrations.civil-registry-demo');
Route::get('/integrations/civil-registry-demo/{person}/portrait', [CivilRegistrySimulationController::class, 'portrait'])
    ->middleware(['auth', 'role:admin,employee', 'throttle:60,1'])->whereNumber('person')
    ->name('integrations.civil-registry-demo.portrait');
Route::get('/integrations/civil-registry-demo/{person}/export', [CivilRegistrySimulationController::class, 'export'])
    ->middleware(['auth', 'role:admin,employee', 'throttle:30,1'])->whereNumber('person')
    ->name('integrations.civil-registry-demo.export');

Route::middleware(['demo.registry.audit', 'role:employee'])
    ->prefix('employee/demo-civil-registry')->name('employee.demo-civil-registry.')
    ->group(function () {
        Route::get('/search', [DemoCivilRegistryController::class, 'search'])->middleware('throttle:30,1')->name('search');
        Route::get('/people/{person}', [DemoCivilRegistryController::class, 'show'])->name('people.show');
        Route::get('/people/{person}/sections/{section}', [DemoCivilRegistryController::class, 'section'])->name('people.section');
        Route::get('/people/{person}/photo', [DemoCivilRegistryController::class, 'photo'])->name('people.photo');
        Route::get('/documents/{document}', [DemoCivilRegistryController::class, 'document'])->name('documents.show');
    });

Route::middleware(['demo.registry.audit', 'role:admin'])
    ->prefix('admin/demo-civil-registry')->name('admin.demo-civil-registry.')
    ->group(function () {
        Route::get('/', [DemoCivilRegistryController::class, 'adminIndex'])->name('index');
        Route::get('/search', [DemoCivilRegistryController::class, 'search'])->middleware('throttle:30,1')->name('search');
        Route::get('/people/{person}', [DemoCivilRegistryController::class, 'show'])->name('people.show');
        Route::get('/people/{person}/sections/{section}', [DemoCivilRegistryController::class, 'section'])->name('people.section');
        Route::get('/people/{person}/photo', [DemoCivilRegistryController::class, 'photo'])->name('people.photo');
        Route::get('/documents/{document}', [DemoCivilRegistryController::class, 'document'])->name('documents.show');
        Route::post('/people', [DemoCivilRegistryController::class, 'storePerson'])->name('people.store');
        Route::patch('/people/{person}', [DemoCivilRegistryController::class, 'updatePerson'])->name('people.update');
        Route::delete('/people/{person}', [DemoCivilRegistryController::class, 'archivePerson'])->name('people.archive');
        Route::post('/people/{person}/photo', [DemoCivilRegistryController::class, 'storePhoto'])->name('people.photo.store');
        Route::post('/families', [DemoCivilRegistryController::class, 'storeFamily'])->name('families.store');
        Route::patch('/families/{family}', [DemoCivilRegistryController::class, 'updateFamily'])->name('families.update');
        Route::delete('/families/{family}', [DemoCivilRegistryController::class, 'archiveFamily'])->name('families.archive');
        Route::post('/families/{family}/members', [DemoCivilRegistryController::class, 'storeFamilyMember'])->name('families.members.store');
        Route::post('/records', [DemoCivilRegistryController::class, 'storeRecord'])->name('records.store');
        Route::patch('/records/{record}', [DemoCivilRegistryController::class, 'updateRecord'])->name('records.update');
        Route::delete('/records/{record}', [DemoCivilRegistryController::class, 'archiveRecord'])->name('records.archive');
        Route::post('/documents', [DemoCivilRegistryController::class, 'storeDocument'])->name('documents.store');
        Route::put('/documents/{document}', [DemoCivilRegistryController::class, 'replaceDocument'])->name('documents.replace');
        Route::delete('/documents/{document}', [DemoCivilRegistryController::class, 'archiveDocument'])->name('documents.archive');
        Route::get('/audits', [DemoCivilRegistryController::class, 'audits'])->name('audits.index');
    });

Route::get('/reset-password/{token}', [EmployeePasswordController::class, 'form'])->middleware('guest')->name('password.reset');
Route::get('/account-activation/{citizen}/images/{field}', [\App\Http\Controllers\RemoteActivationController::class, 'image'])->middleware(['auth','throttle:60,1'])->name('account-activation.image');
Route::get('/mock-activation/{citizen}/images/{kind}', [\App\Http\Controllers\MockActivationController::class, 'image'])->middleware(['auth','throttle:60,1'])->name('mock-activation.image');
Route::post('/reset-password', [EmployeePasswordController::class, 'reset'])->middleware(['guest', 'throttle:6,1'])->name('password.update');

// =====================================================
// الصفحة الرئيسية وأقسام الخدمات
// =====================================================

Route::get('/', function () {
    return view('public.home');
})->name('home');

Route::get('/platform/{page}', function (string $page) {
    return view('public.platform-info', ['page' => config('platform_pages.'.$page)]);
})->whereIn('page', ['about', 'privacy', 'terms', 'data-protection', 'guide'])->name('platform.page');

Route::view('/help/technical-issue', 'public.contact', ['mode' => 'technical'])->name('help.technical-issue');

Route::redirect('/services', '/e-services', 302)->name('services.index');
Route::get('/e-services', [\App\Http\Controllers\EServicesHubController::class, 'index'])->name('e-services.index');
Route::get('/inquiries', [\App\Http\Controllers\InquiryHubController::class, 'index'])->name('inquiries.index');
Route::get('/inquiries/{sector}', [\App\Http\Controllers\InquiryHubController::class, 'index'])->whereIn('sector', ['all', 'identity', 'passports', 'traffic', 'appointments', 'documents', 'dependents', 'payments'])->name('inquiries.sector');
Route::get('/verify', [\App\Http\Controllers\UnifiedVerificationController::class, 'index'])->name('public.verify');
Route::post('/verify', [\App\Http\Controllers\UnifiedVerificationController::class, 'verify'])->middleware('throttle:30,1')->name('public.verify.submit');
Route::get('/verify/birth-certificate/{token}', [BirthCertificateController::class, 'showPublic'])->where('token', '[a-f0-9]{64}')->middleware('throttle:30,1')->name('birth-certificates.verify');
Route::get('/verify/{token}', [\App\Http\Controllers\UnifiedVerificationController::class, 'showToken'])->where('token', '[a-f0-9]{64}')->middleware('throttle:60,1')->name('documents.verify');
Route::get('/services/catalog/{service:code}', [GovernmentServiceController::class, 'show'])->name('services.catalog.show');
Route::get('/services/civil-registry/{guideKey}', function (string $guideKey) {
    $guide = config('civil_registry_guides.'.$guideKey);
    abort_unless(is_array($guide), 404);

    return response()->view('public.services.civil-registry-guide', compact('guide'));
})->whereIn('guideKey', ['identity', 'birth', 'death', 'corrections'])->name('services.civil-registry.guide');
Route::get('/services/identity', [GovernmentServiceController::class, 'index'])->defaults('documentType', 'identity')->name('services.identity');

Route::get('/services/passports', [GovernmentServiceController::class, 'index'])->defaults('documentType', 'passport')->name('services.passports');

Route::get('/services/driving-licenses', [GovernmentServiceController::class, 'index'])->defaults('documentType', 'driving_license')->name('services.driving-licenses');

Route::get('/appointments/book', function () {
    return view('public.appointments');
})->name('appointments.book');

// =====================================================
// الاستعلام والتواصل — واجهات تجريبية
// =====================================================

Route::get('/inquiry/request', [ApplicationTrackingController::class, 'inquiry'])->middleware(['auth', 'throttle:60,1'])->name('inquiry.reference');
Route::get('/inquiry/my-requests', fn () => redirect()->route(auth()->user()->role === 'employee' ? 'employee.tracking.index' : (auth()->user()->role === 'admin' ? 'admin.requests.index' : 'citizen.applications.index')))->middleware('auth')->name('inquiry.mine');

Route::view('/contact', 'public.contact', [
    'mode' => 'contact',
])->name('contact.index');

Route::view('/contact/report', 'public.contact', [
    'mode' => 'report',
])->name('contact.report');

Route::view('/contact/complaint', 'public.contact', [
    'mode' => 'complaint',
])->name('contact.complaint');

// =====================================================
// تفاصيل خدمات بطاقة الهوية
// =====================================================

Route::get('/services/identity/{type}', [GovernmentServiceController::class, 'legacyDetail'])->defaults('documentType', 'identity')->name('services.identity.show');
Route::get('/services/passports/{type}', [GovernmentServiceController::class, 'legacyDetail'])->defaults('documentType', 'passport')->name('services.passports.show');
Route::get('/services/driving-licenses/{type}', [GovernmentServiceController::class, 'legacyDetail'])->defaults('documentType', 'driving_license')->name('services.driving-licenses.show');

// =====================================================
// تسجيل الدخول
// =====================================================

Route::get('/login', function () {
    return response()->view('auth.login')->header('Cache-Control', 'no-store, private');
})->middleware('guest')->name('login');

Route::post('/login', [AuthController::class, 'login'])->middleware(['guest', 'throttle:login'])->name('login.post');

// =====================================================
// إنشاء حساب
// =====================================================

Route::get('/register', [RegistrationController::class, 'show'])->middleware('guest')->name('register');
Route::post('/register', [RegistrationController::class, 'store'])->middleware(['guest', 'throttle:10,1'])->name('register.post');
Route::match(['get','post'], '/register/password', [\App\Http\Controllers\LinkedRegistrationController::class, 'password'])->middleware(['guest','throttle:10,1'])->name('register.password');
Route::middleware('guest')->controller(RegistrationController::class)->group(function () {
    Route::get('/register/captcha', 'captcha')->middleware('throttle:30,1')->name('register.captcha');
    Route::post('/register/captcha/check', 'checkCaptcha')->middleware('throttle:10,1')->name('register.captcha.check');
    Route::get('/register/verify', 'verifyPage')->name('register.verify');
    Route::post('/register/verify', 'verify')->middleware('throttle:10,1')->name('register.verify.post');
    Route::post('/register/resend', 'resend')->middleware('throttle:5,1')->name('register.resend');
    Route::post('/register/edit', 'edit')->middleware('throttle:10,1')->name('register.edit');
});
Route::get('/register/complete', [RegistrationController::class, 'complete'])->name('register.complete');
Route::view('/terms', 'auth.terms')->name('terms');

// =====================================================
// استعادة كلمة المرور وتسجيل الخروج
// =====================================================

Route::get('/forgot-password', function (Request $request, LocalPasswordRecovery $recovery) {
    $state = $recovery->pending($request);

    return response()->view('auth.forgot-password', ['stage' => $state ? ($state['verified'] ? 3 : 2) : 1, 'recoveryEmail' => $state['email'] ?? null])->header('Cache-Control', 'no-store, private')->header('Referrer-Policy', 'no-referrer');
})->middleware('guest')->name('password.request');

Route::post('/forgot-password', function (Request $request) {
    $request->session()->forget('local_recovery_password');
    $request->validate([
        'email' => 'required|email',
    ], [
        'email.required' => 'البريد الإلكتروني مطلوب.',
        'email.email' => 'البريد الإلكتروني غير صحيح.',
    ]);

    if (LocalPasswordRecovery::enabled()) {
        $preview = app(LocalPasswordRecovery::class)->start($request, $request->input('email'));
        if ($preview === null) {
            return redirect()->route('password.request')->withErrors(['email' => 'تجربة محلية: لا يوجد حساب نشط بهذا البريد. تحقق من البريد المسجّل وحالة الحساب؛ لم يُنشأ رمز استعادة.'])->withInput($request->only('email'));
        }
        $response = redirect()->route('password.request')->with('status', 'تم إنشاء رمز الاستعادة المحلي. انسخه من النافذة، ثم أدخله للمتابعة. لم يُرسل بريد فعلي.');

        return $response->with('local_recovery_preview', Crypt::encryptString(json_encode($preview, JSON_THROW_ON_ERROR)));
    }

    // سلوك النموذج الأكاديمي الحالي: لا يوجد إرسال بريد فعلي.
    return back()->with(
        'status',
        'استعادة كلمة المرور عبر هذه الصفحة غير متاحة حاليًا. لم تُرسل رسالة استعادة.'
    );
})->middleware(['guest', 'throttle:6,1,password-recovery-email:'])->name('password.email');

Route::post('/forgot-password/local/verify', [LocalPasswordRecoveryController::class, 'verify'])->middleware(['guest', 'throttle:6,1,password-recovery-code:'])->block(10, 10)->name('password.local.verify');
Route::post('/forgot-password/local/reset', [LocalPasswordRecoveryController::class, 'complete'])->middleware(['guest', 'throttle:6,1,password-recovery-save:'])->block(10, 10)->name('password.local.complete');

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/logout/confirm', fn () => response()->view('auth.confirm-logout')
    ->header('Cache-Control', 'no-store, private'))->middleware('auth')->name('logout.confirm');
Route::get('/notifications/unread-count', function (Request $request) {
    $cursor = $request->validate(['since' => ['required_with:after_id', 'integer', 'min:0', 'max:253402300799'],
        'after_id' => ['sometimes', 'uuid'], 'account' => ['sometimes', 'integer', 'min:1']]);
    $user = $request->user();
    abort_if(isset($cursor['account']) && (int) $cursor['account'] !== $user->id, 403);
    $result = ['unread' => $user->unreadNotifications()->count()];
    if (isset($cursor['since'])) {
        $since = \Illuminate\Support\Carbon::createFromTimestamp($cursor['since'], config('app.timezone'));
        $notifications = $user->notifications()->reorder()
            ->where('created_at', '>=', $since)->where('created_at', '<', now()->startOfSecond())
            ->when(isset($cursor['after_id']), fn ($query) => $query->where(fn ($after) => $after
                ->where('created_at', '>', $since)->orWhere(fn ($sameTime) => $sameTime
                    ->where('created_at', $since)->where('id', '>', $cursor['after_id']))))
            ->orderBy('created_at')->orderBy('id')->limit(20)->get(['id', 'created_at', 'data']);
        $result['notifications'] = $notifications->map(fn ($notification) => [
            'id' => $notification->id, 'timestamp' => $notification->created_at->timestamp,
            'title' => is_string($notification->data['title'] ?? null) ? \Illuminate\Support\Str::limit($notification->data['title'], 160) : 'إشعار جديد',
        ]);
    }

    return response()->json($result)->header('Cache-Control', 'no-store, private');
})->middleware(['auth', 'throttle:60,1,notification-count:'])->name('notifications.unread-count');
Route::get('/profile', [ProfileController::class, 'edit'])->middleware('auth')->name('profile.edit');
Route::get('/profile/portrait', [ProfileController::class, 'portrait'])->middleware('auth')->name('profile.portrait');
Route::get('/locations/residence/{country}', [ResidenceLocationController::class, 'show'])->middleware('auth')->where('country', '[A-Z]{2}')->name('locations.residence');
Route::patch('/profile', [ProfileController::class, 'update'])->middleware(['auth', 'throttle:20,1'])->name('profile.update');

Route::get('/attachments/{attachment}/preview', [CitizenAttachmentController::class, 'preview'])->middleware('auth')->name('attachments.preview');
Route::get('/attachments/{attachment}/download', [CitizenAttachmentController::class, 'download'])->middleware('auth')->name('attachments.download');

// =====================================================
// صفحات المواطن
// =====================================================

Route::get('/identity-card/forms/{form}/photo', [IdentityCardFormController::class, 'photo'])->middleware('auth')->name('citizen.identity-card.photo');
Route::get('/identity-card/forms/{form}/witness-selfie/{position}', [IdentityCardFormController::class, 'witnessSelfie'])->middleware('auth')->whereIn('position', ['1', '2'])->name('citizen.identity-card.witness-selfie');
Route::get('/employee/identity-card/{form}', [IdentityCardFormController::class, 'employee'])->middleware(['auth', 'role:employee'])->name('employee.identity-card.show');
Route::middleware('auth')->prefix('identity-workflow')->name('identity-workflow.')->group(function () {
    Route::post('/{form}/visit-simulation', [\App\Http\Controllers\IdentityJourneyController::class, 'simulate'])
        ->middleware('throttle:20,1')->name('evidence.simulate');
    Route::post('/{form}/visit-evidence', [\App\Http\Controllers\IdentityJourneyController::class, 'store'])->middleware('throttle:20,1')->name('evidence.store');
    Route::post('/visit-evidence/{evidence}/review', [\App\Http\Controllers\IdentityJourneyController::class, 'review'])->name('evidence.review');
    Route::get('/visit-evidence/{evidence}/file', [\App\Http\Controllers\IdentityJourneyController::class, 'file'])->name('evidence.file');
    Route::post('/{form}/witness-attendance', [\App\Http\Controllers\IdentityJourneyController::class, 'witnesses'])->middleware('throttle:20,1')->name('witnesses');
    Route::get('/reception', [IdentityWorkflowController::class, 'reception'])->name('reception');
    Route::post('/{form}/arrival', [IdentityWorkflowController::class, 'arrival'])->middleware('throttle:20,1')->name('arrival');
    Route::post('/{form}/security-paper', [IdentityWorkflowController::class, 'security'])->middleware('throttle:20,1')->name('security');
    Route::get('/{form}/fingerprint', [IdentityWorkflowController::class, 'device'])->name('device');
    Route::post('/{form}/fingerprint', [IdentityWorkflowController::class, 'capture'])->middleware('throttle:10,1')->name('capture');
    Route::post('/{form}/manual-device-result', [IdentityWorkflowController::class, 'manual'])->middleware('throttle:10,1')->name('manual');
    Route::get('/{form}/administration', [IdentityWorkflowController::class, 'administrationShow'])->name('administration.show');
    Route::post('/{form}/administration', [IdentityWorkflowController::class, 'administrationDecide'])->middleware('throttle:20,1')->name('administration.decide');
    Route::post('/{form}/requeue', [IdentityWorkflowController::class, 'requeue'])->middleware('throttle:20,1')->name('administration.requeue');
    Route::get('/{form}/print', [IdentityWorkflowController::class, 'print'])->name('print');
    Route::post('/{form}/simulated-card', [IdentityWorkflowController::class, 'issueSimulatedCard'])->middleware('throttle:10,1')->name('simulated-card.issue');
    Route::get('/{form}/simulated-card', [IdentityWorkflowController::class, 'simulatedCard'])->name('simulated-card.show');
});
Route::get('/residence/districts/{district}/officials', [NeighborhoodOfficialController::class, 'officials'])->middleware(['auth', 'throttle:60,1'])->name('residence.officials');

Route::middleware('auth')->prefix('simulation/identity-attestations')->name('simulation.identity-attestations.')->group(function () {
    Route::get('/', [IdentityAttestationController::class, 'index'])->name('index');
    Route::get('/notifications', [IdentityAttestationController::class, 'feed'])->middleware('throttle:60,1')->name('feed');
    Route::get('/{attestation}', [IdentityAttestationController::class, 'show'])->name('show');
    Route::post('/{attestation}/open', [IdentityAttestationController::class, 'open'])->name('open');
    Route::post('/{attestation}/decision', [IdentityAttestationController::class, 'decide'])->middleware('throttle:20,1')->name('decide');
});

Route::get('/citizen/lost-cards', [\App\Http\Controllers\LostCardController::class, 'index'])
    ->middleware('auth')->name('citizen.lost-cards.index');

Route::middleware(['auth', 'role:citizen'])
    ->prefix('citizen')
    ->name('citizen.')
    ->group(function () {

        Route::get('/identity-renewal/start', [\App\Http\Controllers\IdentityRenewalController::class, 'start'])->name('identity-renewal.start');
        Route::post('/lost-cards', [\App\Http\Controllers\LostCardController::class, 'report'])->middleware('throttle:10,1,lost-card-report:')->name('lost-cards.report');
        Route::get('/lost-cards/{case}', [\App\Http\Controllers\LostCardController::class, 'show'])->name('lost-cards.show');
        Route::post('/lost-cards/{case}/confirm', [\App\Http\Controllers\LostCardController::class, 'confirm'])->middleware('throttle:20,1,lost-card-confirm:')->name('lost-cards.confirm');
        Route::get('/lost-cards/{case}/replacement', [\App\Http\Controllers\LostCardController::class, 'form'])->name('lost-cards.form');
        Route::post('/lost-cards/{case}/replacement/send-otp', [\App\Http\Controllers\LostCardController::class, 'sendOtp'])->middleware('throttle:10,1,lost-card-otp:')->name('lost-cards.send-otp');
        Route::post('/lost-cards/{case}/replacement/verify-otp', [\App\Http\Controllers\LostCardController::class, 'verifyOtp'])->middleware('throttle:15,1,lost-card-verify:')->name('lost-cards.verify-otp');
        Route::post('/lost-cards/{case}/replacement/save', [\App\Http\Controllers\LostCardController::class, 'saveStep'])->middleware('throttle:30,1,lost-card-save:')->name('lost-cards.save');
        Route::post('/lost-cards/{case}/replacement', [\App\Http\Controllers\LostCardController::class, 'submit'])->middleware('throttle:10,1,lost-card-submit:')->name('lost-cards.submit');
        Route::get('/lost-cards/{case}/verify/{agency}', [\App\Http\Controllers\LostCardController::class, 'verify'])->whereIn('agency', ['police', 'newspaper'])->middleware('throttle:30,1')->name('lost-cards.verify');
        Route::get('/identity-renewal/{form}', [\App\Http\Controllers\IdentityRenewalController::class, 'show'])->name('identity-renewal.show');
        Route::get('/identity-renewal/{form}/pickup-form.pdf', [\App\Http\Controllers\IdentityRenewalController::class, 'pickupForm'])
            ->middleware('throttle:12,1')->name('identity-renewal.pickup-form');
        Route::post('/identity-renewal/{form}', [\App\Http\Controllers\IdentityRenewalController::class, 'save'])->middleware('throttle:30,1')->name('identity-renewal.save');
        Route::get('/identity-card', [IdentityCardFormController::class, 'index'])->name('identity-card.index');
        Route::get('/identity-card/start', [IdentityCardFormController::class, 'start'])->name('identity-card.start');
        Route::post('/birth-certificates/drafts', [BirthCertificateController::class, 'saveDraft'])->middleware('throttle:20,1')->name('birth-certificates.drafts.store');
        Route::post('/identity-card', [IdentityCardFormController::class, 'store'])->middleware('throttle:10,1,identity-card-create:')->name('identity-card.store');
        Route::get('/identity-card/{form}', [IdentityCardFormController::class, 'show'])->name('identity-card.show');
        Route::post('/identity-card/{form}/witness-lookup', [IdentityCardFormController::class, 'lookupWitness'])->middleware('throttle:10,1,identity-card-witness-lookup:')->name('identity-card.witness.lookup');
        Route::post('/identity-card/{form}', [IdentityCardFormController::class, 'save'])->middleware('throttle:30,1,identity-card-save:')->name('identity-card.save');
        Route::post('/identity-card/{form}/submit', [IdentityCardFormController::class, 'submit'])->middleware('throttle:10,1,identity-card-submit:')->name('identity-card.submit');
        Route::post('/identity-card/{form}/attestation', [IdentityAttestationController::class, 'store'])->middleware('throttle:10,1,identity-card-attestation:')->name('identity-card.attestation.store');

        Route::get('/dashboard', [\App\Http\Controllers\WorkspaceController::class, 'citizen'])->name('dashboard');
        Route::get('/reports', [\App\Http\Controllers\CitizenPortalFeaturesController::class, 'reports'])->name('reports');
        Route::get('/digital-documents', [\App\Http\Controllers\CitizenPortalFeaturesController::class, 'digitalDocuments'])->name('digital-documents');
        Route::get('/family', [\App\Http\Controllers\CitizenPortalFeaturesController::class, 'family'])->name('family');
        Route::post('/family/dependents', [\App\Http\Controllers\CitizenPortalFeaturesController::class, 'storeDependent'])->middleware('throttle:20,1')->name('family.dependents.store');
        Route::patch('/family/dependents/{id}', [\App\Http\Controllers\CitizenPortalFeaturesController::class, 'updateDependent'])->whereNumber('id')->name('family.dependents.update');
        Route::delete('/family/dependents/{id}', [\App\Http\Controllers\CitizenPortalFeaturesController::class, 'destroyDependent'])->whereNumber('id')->name('family.dependents.destroy');
        Route::get('/vehicles', [\App\Http\Controllers\CitizenPortalFeaturesController::class, 'vehicles'])->name('vehicles');
        Route::post('/vehicles', [\App\Http\Controllers\CitizenPortalFeaturesController::class, 'storeVehicle'])->middleware('throttle:20,1')->name('vehicles.store');
        Route::post('/vehicles/violations/{id}/pay', [\App\Http\Controllers\CitizenPortalFeaturesController::class, 'payViolation'])->whereNumber('id')->middleware('throttle:20,1')->name('vehicles.violations.pay');
        Route::patch('/contact-profile', [\App\Http\Controllers\CitizenPortalFeaturesController::class, 'updateContact'])->middleware('throttle:20,1')->name('contact.update');

        Route::get('/data', [CitizenDataController::class, 'show'])->name('data');
        Route::get('/account/status', [CitizenAccountController::class, 'status'])->name('account.status');
        Route::post('/account/mock-face', [\App\Http\Controllers\MockActivationController::class, 'capture'])->middleware('throttle:6,1,mock-face:')->name('account.mock-face');
        Route::post('/account/mock-correction', [\App\Http\Controllers\MockActivationController::class, 'correct'])->middleware('throttle:6,1,mock-correction:')->name('account.mock-correction');
        Route::post('/account/activation-request', [CitizenAccountController::class, 'submit'])->middleware('throttle:6,1')->name('account.activation-request');
        Route::post('/account/activation/code', [\App\Http\Controllers\RemoteActivationController::class, 'send'])->middleware('throttle:6,1')->name('account.remote.code');
        Route::post('/account/activation/verify', [\App\Http\Controllers\RemoteActivationController::class, 'verify'])->middleware('throttle:10,1')->name('account.remote.verify');
        Route::post('/account/activation/documents', [\App\Http\Controllers\RemoteActivationController::class, 'submit'])->middleware('throttle:6,1')->name('account.remote.submit');
        Route::get('/services/{service}/attachments', [CitizenAttachmentController::class, 'index'])->name('services.attachments.index');
        Route::post('/services/{service}/attachments', [CitizenAttachmentController::class, 'store'])->middleware('throttle:20,1')->name('services.attachments.store');
        Route::get('/applications/{id}/attachments', [CitizenAttachmentController::class, 'application'])->name('applications.attachments.index');
        Route::post('/applications/{id}/attachments', [CitizenAttachmentController::class, 'storeForApplication'])->middleware('throttle:20,1')->name('applications.attachments.store');
        Route::delete('/attachments/{attachment}', [CitizenAttachmentController::class, 'destroy'])->name('attachments.destroy');
        Route::get('/applications', [ApplicationTrackingController::class, 'index'])->name('applications.index');
        Route::get('/demo-postal', [\App\Http\Controllers\CitizenDemoPostalController::class, 'show'])->name('demo-postal.show');
        Route::post('/demo-postal/pay', [\App\Http\Controllers\CitizenDemoPostalController::class, 'pay'])
            ->middleware('throttle:10,1,demo-postal-pay:')->name('demo-postal.pay');

        Route::get('/applications/new', [GovernmentServiceController::class, 'entry'])->middleware(EnsureCitizenDataIsComplete::class)->name('applications.create');
        Route::match(['get', 'post'], '/services/{service}/start', [GovernmentServiceController::class, 'start'])->middleware([EnsureCitizenDataIsComplete::class, 'throttle:30,1'])->name('services.start');
        Route::post('/services/{service}/preview', [ServiceRequestController::class, 'preview'])->middleware([EnsureCitizenDataIsComplete::class, 'throttle:30,1'])->name('services.preview');
        Route::post('/services/{service}/driving-license-draft', [DrivingLicenseDraftController::class, 'save'])->middleware(['throttle:20,1', EnsureCitizenDataIsComplete::class])->name('services.driving-license-draft.store');
        Route::get('/applications/preview/{token}', [ServiceRequestController::class, 'review'])->whereUuid('token')->name('applications.preview');
        Route::post('/services/{service}/submit', [ServiceRequestController::class, 'submit'])->middleware([EnsureCitizenDataIsComplete::class, 'throttle:15,1'])->name('services.submit');
        Route::get('/applications/{id}/verifications', [ElectronicVerificationController::class, 'show'])->name('verifications.show');
        Route::get('/applications/{id}/success', [ServiceRequestController::class, 'success'])->name('applications.success');
        Route::get('/applications/{id}/driving-license-form.pdf', [DrivingLicenseFormController::class, 'download'])->whereNumber('id')->name('applications.driving-license.pdf');
        Route::get('/applications/{id}/payment-receipt.pdf', [PaymentReceiptController::class, 'download'])->whereNumber('id')->name('applications.payment-receipt.pdf');

        Route::get('/applications/{id}', [ApplicationTrackingController::class, 'show'])->name('applications.show');
        Route::get('/applications/{id}/correction', [ApplicationReviewController::class, 'correction'])->name('applications.correction');
        Route::post('/applications/{id}/resubmit', [ApplicationReviewController::class, 'resubmit'])->middleware('throttle:20,1')->name('applications.resubmit');
        Route::post('/applications/{id}/requirements/check', [CitizenDataController::class, 'recheckRequirements'])->name('applications.requirements.check');

        Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
        Route::get('/applications/{id}/operations', [RequestOperationsController::class, 'show'])->name('applications.operations');
        Route::post('/applications/{id}/appointments', [AppointmentController::class, 'book'])->middleware('throttle:20,1')->name('applications.appointments.store');
        Route::patch('/appointments/{appointment}', [AppointmentController::class, 'change'])->name('appointments.update');

        Route::get('/documents', [CitizenDataController::class, 'documents'])->name('documents.index');
        Route::get('/documents/{id}', [DocumentIssuanceController::class, 'show'])->name('documents.show');
        Route::get('/documents/{id}/preview', [DocumentIssuanceController::class, 'preview'])->name('documents.preview');
        Route::get('/documents/{id}/download', [DocumentIssuanceController::class, 'download'])->name('documents.download');
        Route::get('/documents/{id}/electronic-card', [DocumentIssuanceController::class, 'electronicCard'])->name('documents.electronic-card');
        Route::get('/documents/{id}/identity-card.pdf', [DocumentIssuanceController::class, 'identityCardPdf'])->middleware('throttle:12,1')->name('documents.identity-card.pdf');
        Route::post('/documents/{id}/delivery', [DocumentIssuanceController::class, 'choose'])->name('documents.delivery.choose');

        Route::get('/notifications', [CitizenNotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [CitizenNotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{id}/read', [CitizenNotificationController::class, 'read'])->whereUuid('id')->name('notifications.read');
        Route::post('/notifications/{id}/open', [CitizenNotificationController::class, 'open'])->whereUuid('id')->name('notifications.open');

        Route::get('/payments', [RequestOperationsController::class, 'payments'])->name('payments.index');

        // مسارات محاكاة الدفع عبر المحافظ الإلكترونية
        Route::get('/applications/{application}/payment-details', [MockWalletPaymentController::class, 'details'])->name('applications.payment-details');
        Route::post('/applications/{application}/payment-otp', [MockWalletPaymentController::class, 'requestOtp'])->name('applications.payment-otp');
        Route::post('/applications/{application}/payment-verify', [MockWalletPaymentController::class, 'verifyPayment'])->name('applications.payment-verify');

    });

// =====================================================
// صفحات الموظف
// =====================================================

Route::middleware(['auth', 'role:employee'])
    ->prefix('employee')
    ->name('employee.')
    ->group(function () {

        Route::get('/dashboard', [\App\Http\Controllers\WorkspaceController::class, 'employee'])->name('dashboard');
        Route::get('/neighborhood-attestations', [NeighborhoodAttestationController::class, 'index'])->name('neighborhood-attestations.index');
        Route::get('/neighborhood-attestations/{attestation}', [NeighborhoodAttestationController::class, 'show'])->name('neighborhood-attestations.show');
        Route::post('/neighborhood-attestations/{attestation}/confirm', [NeighborhoodAttestationController::class, 'confirm'])->middleware('throttle:6,1')->name('neighborhood-attestations.confirm');
        Route::post('/neighborhood-attestations/{attestation}/decision', [NeighborhoodAttestationController::class, 'decide'])->middleware('throttle:10,1')->name('neighborhood-attestations.decide');

        Route::get('/applications', [ApplicationReviewController::class, 'index'])->name('applications.index');
        Route::get('/reports', [OperationalReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [OperationalReportController::class, 'export'])->middleware('throttle:10,1')->name('reports.export');
        Route::get('/applications/{id}/verifications', [ElectronicVerificationController::class, 'show'])->name('verifications.show');
        Route::post('/applications/{id}/verifications', [ElectronicVerificationController::class, 'start'])->middleware('throttle:10,1')->name('verifications.start');
        Route::get('/verifications', [ElectronicVerificationController::class, 'index'])->name('verifications.index');
        Route::get('/tracking', [ApplicationTrackingController::class, 'index'])->name('tracking.index');
        Route::get('/tracking/{id}', [ApplicationTrackingController::class, 'show'])->name('tracking.show');
        Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
        Route::get('/appointment-slots', [AppointmentController::class, 'slots'])->name('appointment-slots.index');
        Route::post('/appointment-slots', [AppointmentController::class, 'saveSlot'])->name('appointment-slots.store');
        Route::patch('/appointment-slots/{slot}', [AppointmentController::class, 'saveSlot'])->name('appointment-slots.update');
        Route::get('/applications/{id}/operations', [RequestOperationsController::class, 'show'])->name('applications.operations');
        Route::post('/applications/{id}/appointments', [AppointmentController::class, 'book'])->name('applications.appointments.store');
        Route::patch('/appointments/{appointment}', [AppointmentController::class, 'change'])->name('appointments.update');
        Route::post('/applications/{id}/examinations', [RequestOperationsController::class, 'examination'])->name('applications.examinations.store');
        Route::post('/applications/{id}/driving-tests', [DrivingLicenseTestController::class, 'store'])->whereNumber('id')->name('applications.driving-tests.store');
        Route::post('/applications/{id}/charges', [RequestOperationsController::class, 'charge'])->name('applications.charges.store');
        Route::post('/applications/{id}/payments', [RequestOperationsController::class, 'payment'])->name('applications.payments.store');
        Route::get('/payments', [RequestOperationsController::class, 'payments'])->name('payments.index');

        // مسارات محاكاة الدفع عبر المحافظ الإلكترونية
        Route::get('/applications/{application}/payment-details', [MockWalletPaymentController::class, 'details'])->name('applications.payment-details');
        Route::post('/applications/{application}/payment-otp', [MockWalletPaymentController::class, 'requestOtp'])->name('applications.payment-otp');
        Route::post('/applications/{application}/payment-verify', [MockWalletPaymentController::class, 'verifyPayment'])->name('applications.payment-verify');
        Route::get('/attachments', [CitizenAttachmentController::class, 'employeeIndex'])->name('attachments.index');
        Route::patch('/attachments/{attachment}/review', [CitizenAttachmentController::class, 'review'])->name('attachments.review');

        Route::get('/applications/{id}/review', [ApplicationReviewController::class, 'show'])->name('applications.review');
        Route::get('/applications/{application}/document-preview', [IdentityDocumentPreviewController::class, 'show'])->name('applications.document-preview');
        Route::post('/applications/{application}/document-preview/status', [IdentityDocumentPreviewController::class, 'updateStatus'])->name('applications.document-preview.status');
        Route::get('/applications/{application}/document-preview/pdf', [IdentityDocumentPreviewController::class, 'downloadPdf'])->name('applications.document-preview.pdf');
        Route::post('/applications/{id}/identity-step', [ApplicationReviewController::class, 'identityStep'])->middleware('throttle:30,1')->name('applications.identity-step');
        Route::post('/applications/{id}/decisions', [ApplicationReviewController::class, 'decide'])->middleware('throttle:30,1')->name('applications.decisions');
        Route::post('/applications/{id}/assignment', [ApplicationReviewController::class, 'assign'])->name('applications.assignment');
        Route::post('/applications/{id}/deficiencies/{deficiency}/resolve', [ApplicationReviewController::class, 'resolve'])->name('applications.deficiencies.resolve');
        Route::post('/applications/{id}/requirements/check', [CitizenDataController::class, 'recheckRequirements'])->name('applications.requirements.check');

        Route::get('/accounts', [CitizenAccountController::class, 'index'])->name('accounts.index');
        Route::get('/accounts/{citizen}', [CitizenAccountController::class, 'show'])->name('accounts.show');
        Route::post('/accounts/{citizen}/review', [\App\Http\Controllers\RemoteActivationController::class, 'review'])->middleware('throttle:10,1')->name('accounts.review');
        Route::post('/accounts/{citizen}/mock-review', [\App\Http\Controllers\MockActivationController::class, 'review'])->middleware('throttle:10,1')->name('accounts.mock-review');
        Route::post('/accounts/{citizen}/mock-registry-check', [\App\Http\Controllers\MockActivationController::class, 'checkRegistry'])->middleware('throttle:20,1')->name('accounts.mock-registry-check');
        Route::get('/notifications', [EmployeeNotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [EmployeeNotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{id}/read', [EmployeeNotificationController::class, 'read'])->whereUuid('id')->name('notifications.read');
        Route::post('/notifications/{id}/open', [EmployeeNotificationController::class, 'open'])->whereUuid('id')->name('notifications.open');
        Route::post('/accounts/{citizen}/confirm', [CitizenAccountController::class, 'confirm'])->middleware('throttle:10,1')->name('accounts.confirm');
        Route::post('/accounts/{citizen}/prepare', [CitizenAccountController::class, 'prepare'])->middleware('throttle:5,1,activation-prepare:')->name('accounts.prepare');
        Route::post('/accounts/{citizen}/finger', [CitizenAccountController::class, 'finger'])->middleware('throttle:15,1,activation-finger:')->name('accounts.finger');
        Route::post('/accounts/{citizen}/code', [CitizenAccountController::class, 'sendActivationCode'])->middleware('throttle:5,1,activation-code:')->name('accounts.code');
        Route::post('/accounts/{citizen}/verify-code', [CitizenAccountController::class, 'verifyActivationCode'])->middleware('throttle:10,1,activation-verify:')->name('accounts.verify-code');
        Route::get('/citizens', [CitizenDataController::class, 'search'])->name('citizens.index');
        Route::get('/citizens/{citizen}', [CitizenDataController::class, 'employeeShow'])->name('citizens.show');

        Route::get('/issuance', [DocumentIssuanceController::class, 'index'])->name('issuance.index');
        Route::get('/issuance/{id}', [DocumentIssuanceController::class, 'review'])->name('issuance.review');
        Route::post('/issuance/{id}', [DocumentIssuanceController::class, 'issue'])->middleware('throttle:20,1')->name('issuance.store');
        Route::get('/deliveries', [DocumentIssuanceController::class, 'deliveries'])->name('deliveries.index');
        Route::get('/documents/{id}', [DocumentIssuanceController::class, 'show'])->name('documents.show');
        Route::get('/documents/{id}/preview', [DocumentIssuanceController::class, 'preview'])->name('documents.preview');
        Route::get('/documents/{id}/download', [DocumentIssuanceController::class, 'download'])->name('documents.download');
        Route::get('/documents/{id}/electronic-card', [DocumentIssuanceController::class, 'electronicCard'])->name('documents.electronic-card');
        Route::post('/documents/{id}/delivery', [DocumentIssuanceController::class, 'choose'])->name('documents.delivery.choose');
        Route::post('/documents/{id}/delivery-status', [DocumentIssuanceController::class, 'status'])->name('documents.delivery.status');
        Route::post('/documents/{id}/regenerate', [DocumentIssuanceController::class, 'regenerate'])->name('documents.regenerate');

    });

// =====================================================
// صفحات المدير
// =====================================================

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/notifications', [EmployeeNotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [EmployeeNotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{id}/read', [EmployeeNotificationController::class, 'read'])->whereUuid('id')->name('notifications.read');

        Route::get('/neighborhood-officials', [NeighborhoodOfficialController::class, 'index'])->name('neighborhood-officials.index');
        Route::get('/neighborhood-officials/suggestions', [NeighborhoodOfficialController::class, 'suggestions'])->middleware('throttle:90,1')->name('neighborhood-officials.suggestions');
        Route::get('/mock-systems', [\App\Http\Controllers\MockActivationController::class, 'systems'])->name('mock-systems.index');
        Route::get('/mock-systems/{person}/portrait', [\App\Http\Controllers\MockActivationController::class, 'registryPortrait'])->whereNumber('person')->name('mock-systems.portrait');
        Route::get('/mock-civil-registry', [\App\Http\Controllers\MockCivilRegistryController::class, 'index'])->name('mock-civil-registry.index');
        Route::patch('/mock-civil-registry/{person}/account', [\App\Http\Controllers\MockCivilRegistryController::class, 'reassignAccount'])
            ->whereNumber('person')->middleware('throttle:10,1')->name('mock-civil-registry.account');
        Route::get('/mock-civil-registry/{person}', [\App\Http\Controllers\MockCivilRegistryController::class, 'show'])->whereNumber('person')->name('mock-civil-registry.show');
        Route::get('/simulations', [\App\Http\Controllers\SimulationCenterController::class, 'index'])->name('simulations.index');
        Route::post('/neighborhood-officials', [NeighborhoodOfficialController::class, 'store'])->middleware('throttle:20,1')->name('neighborhood-officials.store');
        Route::post('/neighborhood-officials/generate-demo', [NeighborhoodOfficialController::class, 'generate'])->middleware('throttle:5,1')->name('neighborhood-officials.generate');
        Route::post('/neighborhood-officials/{official}/demo-password', [NeighborhoodOfficialController::class, 'demoPassword'])->middleware('throttle:10,1')->name('neighborhood-officials.demo-password');
        Route::patch('/neighborhood-officials/{official}', [NeighborhoodOfficialController::class, 'update'])->name('neighborhood-officials.update');

        Route::get('/dashboard', [OperationalReportController::class, 'index'])->name('dashboard');
        Route::get('/requests', [\App\Http\Controllers\AdminRequestController::class, 'index'])->name('requests.index');
        Route::get('/requests/{id}', [\App\Http\Controllers\AdminRequestController::class, 'show'])->whereNumber('id')->name('requests.show');
        Route::post('/requests/{id}/status', [\App\Http\Controllers\AdminRequestController::class, 'updateStatus'])->whereNumber('id')->middleware('throttle:30,1')->name('requests.status');

        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/suggestions', [AdminUserController::class, 'suggestions'])->middleware('throttle:90,1')->name('users.suggestions');
        Route::patch('/users/{user}', [AdminUserController::class, 'update'])->middleware('throttle:30,1')->name('users.update');
        Route::get('/review-permissions', [ReviewPermissionController::class, 'index'])->name('review-permissions.index');
        Route::post('/users/{user}/review-permissions', [ReviewPermissionController::class, 'save'])->middleware('throttle:30,1')->name('review-permissions.save');
        Route::post('/users/{user}/demo-civil-registry-access', [ReviewPermissionController::class, 'updateDemoRegistryAccess'])->middleware('throttle:30,1')->name('review-permissions.demo-registry');

        Route::get('/employees', [EmployeeManagementController::class, 'index'])->name('employees.index');
        Route::get('/employees/suggestions', [EmployeeManagementController::class, 'suggestions'])->middleware('throttle:90,1')->name('employees.suggestions');
        Route::get('/employees/create', [EmployeeManagementController::class, 'create'])->name('employees.create');
        Route::post('/employees', [EmployeeManagementController::class, 'store'])->middleware('throttle:20,1')->name('employees.store');
        Route::get('/employees/{employee}', [EmployeeManagementController::class, 'show'])->name('employees.show');
        Route::patch('/employees/{employee}', [EmployeeManagementController::class, 'update'])->middleware('throttle:30,1')->name('employees.update');
        Route::post('/employees/{employee}/reset-password', [EmployeeManagementController::class, 'resetPassword'])->middleware('throttle:6,1')->name('employees.reset-password');

        Route::get('/services', [AdminGovernmentServiceController::class, 'index'])->name('services.index');
        Route::get('/services/create', [AdminGovernmentServiceController::class, 'create'])->name('services.create');
        Route::post('/services', [AdminGovernmentServiceController::class, 'store'])->name('services.store');
        Route::get('/services/{service}/edit', [AdminGovernmentServiceController::class, 'edit'])->name('services.edit');
        Route::get('/services/{service}/assessment', [AdminGovernmentServiceController::class, 'assessmentForm'])->name('services.assessments.create');
        Route::patch('/services/{service}', [AdminGovernmentServiceController::class, 'update'])->name('services.update');
        Route::post('/services/{service}/assessments', [AdminGovernmentServiceController::class, 'assessment'])->name('services.assessments.store');

        Route::get('/reports', [OperationalReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [OperationalReportController::class, 'export'])->middleware('throttle:10,1')->name('reports.export');

        Route::get('/roles', function () {
            return redirect()->route('admin.users.index');
        })->name('roles.index');

        Route::get('/audit-logs', [OperationalReportController::class, 'audit'])->name('audit-logs.index');
        Route::get('/audit-logs/export', [OperationalReportController::class, 'exportAudit'])->middleware('throttle:6,1')->name('audit-logs.export');

        // إدارة عمليات الدفع والمحافظ الإلكترونية التجريبية
        Route::get('/mock-payments', [AdminMockPaymentController::class, 'index'])->name('mock-payments.index');

    });

foreach (['admin', 'employee'] as $staffRole) {
    Route::middleware(['auth', 'role:'.$staffRole])->prefix($staffRole.'/lost-cards')->name($staffRole.'.lost-cards.')
        ->controller(\App\Http\Controllers\LostCardController::class)->group(function () {
            Route::get('/', 'staff')->name('index');
            Route::get('/{case}', 'staff')->name('show');
            Route::post('/{case}/police', 'police')->middleware('throttle:20,1')->name('police');
            Route::post('/{case}/notice', 'notice')->middleware('throttle:20,1')->name('notice');
            Route::post('/{case}/publish', 'publish')->middleware('throttle:20,1')->name('publish');
            Route::get('/{case}/verify/{agency}', 'verify')->whereIn('agency', ['police', 'newspaper'])->middleware('throttle:30,1')->name('verify');
        });
}

// نهاية الملف — لا تضف وسم إغلاق PHP

Route::middleware(['auth', 'role:admin'])->prefix('admin/passport')->name('admin.passport.')
    ->controller(\App\Http\Controllers\PassportAdminController::class)->group(function () {
        Route::get('/manage', 'index')->name('manage');
        Route::post('/manage', 'store')->name('manage.store');
    });

foreach (['citizen', 'employee', 'admin'] as $passportRole) {
    Route::middleware(['auth', 'role:'.$passportRole])->prefix($passportRole.'/passport')->name($passportRole.'.passport.')
        ->controller(\App\Http\Controllers\PassportApplicationController::class)->group(function () use ($passportRole) {
            if ($passportRole === 'citizen') {
                Route::get('/', 'create')->name('create');
                Route::post('/lookup', 'lookup')->middleware('throttle:20,1')->name('lookup');
                Route::post('/', 'submit')->name('submit');
                Route::post('/{passport}/correct', 'correct')->name('correct');
            } else {
                Route::get('/', 'index')->name('index');
                if ($passportRole === 'employee') {
                    Route::post('/{passport}/action', 'action')->name('action');
                }
            }
            Route::get('/{passport}', 'show')->name('show');
            Route::get('/{passport}/files/{file}', 'file')->name('file');
            Route::get('/{passport}/preview', 'preview')->name('preview');
            Route::get('/{passport}/verify/{token}', 'verifyDocument')->where('token', '[a-f0-9]{64}')->name('verify');
        });
}
