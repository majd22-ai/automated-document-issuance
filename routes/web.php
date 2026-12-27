<?php

use App\Http\Controllers\AdminLostCardSimulationController;
use App\Http\Controllers\ApplicationReviewController;
use App\Http\Controllers\ApplicationTrackingController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BirthCertificateController;
use App\Http\Controllers\CitizenAccountController;
use App\Http\Controllers\CitizenAttachmentController;
use App\Http\Controllers\CitizenDataController;
use App\Http\Controllers\CitizenDemoPostalController;
use App\Http\Controllers\CitizenNotificationController;
use App\Http\Controllers\CitizenPortalFeaturesController;
use App\Http\Controllers\DocumentIssuanceController;
use App\Http\Controllers\DrivingLicenseDraftController;
use App\Http\Controllers\DrivingLicenseFormController;
use App\Http\Controllers\DrivingLicenseTestController;
use App\Http\Controllers\ElectronicVerificationController;
use App\Http\Controllers\EmployeeNotificationController;
use App\Http\Controllers\EmployeePasswordController;
use App\Http\Controllers\EServicesHubController;
use App\Http\Controllers\GovernmentServiceController;
use App\Http\Controllers\IdentityAttestationController;
use App\Http\Controllers\IdentityCardFormController;
use App\Http\Controllers\IdentityDocumentPreviewController;
use App\Http\Controllers\IdentityJourneyController;
use App\Http\Controllers\IdentityRenewalController;
use App\Http\Controllers\IdentityWorkflowController;
use App\Http\Controllers\InquiryHubController;
use App\Http\Controllers\LicenseRenewalController;
use App\Http\Controllers\LinkedRegistrationController;
use App\Http\Controllers\LocalPasswordRecoveryController;
use App\Http\Controllers\LostCardController;
use App\Http\Controllers\LostCardReplacementJourneyController;
use App\Http\Controllers\LostCardSimulationController;
use App\Http\Controllers\MockActivationController;
use App\Http\Controllers\MockWalletPaymentController;
use App\Http\Controllers\NeighborhoodAttestationController;
use App\Http\Controllers\NeighborhoodOfficialController;
use App\Http\Controllers\OperationalReportController;
use App\Http\Controllers\PaymentReceiptController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\RemoteActivationController;
use App\Http\Controllers\RequestOperationsController;
use App\Http\Controllers\ResidenceLocationController;
use App\Http\Controllers\ServiceRequestController;
use App\Http\Controllers\UnifiedVerificationController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\EnsureCitizenDataIsComplete;
use App\Services\Registration\LocalPasswordRecovery;
use App\Services\Registration\MailPasswordRecovery;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

require __DIR__.'/postal.php';
require __DIR__.'/demo_registry.php';

Route::get('/reset-password/{token}', [EmployeePasswordController::class, 'form'])->middleware('guest')->name('password.reset');
Route::get('/account-activation/{citizen}/images/{field}', [RemoteActivationController::class, 'image'])->middleware(['auth', 'throttle:60,1'])->name('account-activation.image');
Route::get('/mock-activation/{citizen}/images/{kind}', [MockActivationController::class, 'image'])->middleware(['auth', 'throttle:60,1'])->name('mock-activation.image');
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
Route::get('/e-services', [EServicesHubController::class, 'index'])->name('e-services.index');
Route::get('/inquiries', [InquiryHubController::class, 'index'])->name('inquiries.index');
Route::get('/inquiries/{sector}', [InquiryHubController::class, 'index'])->whereIn('sector', ['all', 'identity', 'passports', 'traffic', 'appointments', 'documents', 'dependents', 'payments'])->name('inquiries.sector');
Route::get('/verify', [UnifiedVerificationController::class, 'index'])->name('public.verify');
Route::post('/verify', [UnifiedVerificationController::class, 'verify'])->middleware('throttle:30,1')->name('public.verify.submit');
Route::get('/verify/birth-certificate/{token}', [BirthCertificateController::class, 'showPublic'])->where('token', '[a-f0-9]{64}')->middleware('throttle:30,1')->name('birth-certificates.verify');
Route::get('/verify/payment/{token}', [PaymentReceiptController::class, 'verifyPublic'])->where('token', '[a-f0-9]{64}')->middleware('throttle:60,1')->name('payments.verify.token');
Route::get('/verify/{token}', [UnifiedVerificationController::class, 'showToken'])->where('token', '[a-f0-9]{64}')->middleware('throttle:60,1')->name('documents.verify');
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
Route::match(['get', 'post'], '/register/password', [LinkedRegistrationController::class, 'password'])->middleware(['guest', 'throttle:10,1'])->name('register.password');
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

    if (MailPasswordRecovery::enabled()) {
        app(MailPasswordRecovery::class)->sendLink((string) $request->input('email'));

        return redirect()->route('password.request')->with(
            'status',
            'إذا كان البريد الإلكتروني مسجلًا لحساب نشط، فسيصلك رابط إعادة تعيين كلمة المرور خلال دقائق.'
        );
    }

    // سلوك النموذج الأكاديمي الحالي عند عدم إعداد مزود بريد فعلي: لا يوجد إرسال بريد فعلي.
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
        $since = Carbon::createFromTimestamp($cursor['since'], config('app.timezone'));
        $notifications = $user->notifications()->reorder()
            ->where('created_at', '>=', $since)->where('created_at', '<', now()->startOfSecond())
            ->when(isset($cursor['after_id']), fn ($query) => $query->where(fn ($after) => $after
                ->where('created_at', '>', $since)->orWhere(fn ($sameTime) => $sameTime
                ->where('created_at', $since)->where('id', '>', $cursor['after_id']))))
            ->orderBy('created_at')->orderBy('id')->limit(20)->get(['id', 'created_at', 'data']);
        $result['notifications'] = $notifications->map(fn ($notification) => [
            'id' => $notification->id, 'timestamp' => $notification->created_at->timestamp,
            'title' => is_string($notification->data['title'] ?? null) ? Str::limit($notification->data['title'], 160) : 'إشعار جديد',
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
    Route::post('/{form}/visit-simulation', [IdentityJourneyController::class, 'simulate'])
        ->middleware('throttle:20,1')->name('evidence.simulate');
    Route::post('/{form}/visit-evidence', [IdentityJourneyController::class, 'store'])->middleware('throttle:20,1')->name('evidence.store');
    Route::post('/visit-evidence/{evidence}/review', [IdentityJourneyController::class, 'review'])->name('evidence.review');
    Route::get('/visit-evidence/{evidence}/file', [IdentityJourneyController::class, 'file'])->name('evidence.file');
    Route::post('/{form}/witness-attendance', [IdentityJourneyController::class, 'witnesses'])->middleware('throttle:20,1')->name('witnesses');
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

Route::middleware(['auth', 'role:citizen'])->prefix('simulation/lost-card')->name('simulation.lost-card.')->group(function () {
    Route::get('/', [LostCardSimulationController::class, 'index'])->name('index');
    Route::get('/police/create', [LostCardSimulationController::class, 'policeForm'])->name('police.create');
    Route::post('/police', [LostCardSimulationController::class, 'storePoliceReport'])->middleware('throttle:15,1')->name('police.store');
    Route::get('/police/{report}', [LostCardSimulationController::class, 'showPoliceReport'])->name('police.show');
    Route::get('/police/{report}/pdf', [LostCardSimulationController::class, 'downloadPoliceReportPdf'])->name('police.pdf');
    Route::get('/publication', [LostCardSimulationController::class, 'publicationStart'])->name('publication.start');
    Route::post('/publication/verify-report', [LostCardSimulationController::class, 'verifyReportForPublication'])->middleware('throttle:20,1')->name('publication.verify');
    Route::post('/publication/review', [LostCardSimulationController::class, 'reviewPublication'])->middleware('throttle:20,1')->name('publication.review');
    Route::post('/publication', [LostCardSimulationController::class, 'storePublication'])->middleware('throttle:15,1')->name('publication.store');
    Route::get('/publication/{publication}', [LostCardSimulationController::class, 'showPublication'])->name('publication.show');
    Route::get('/publication/{publication}/newspaper.pdf', [LostCardSimulationController::class, 'downloadNewspaperPdf'])->name('publication.newspaper');
    Route::get('/publication/{publication}/certificate.pdf', [LostCardSimulationController::class, 'downloadCertificatePdf'])->name('publication.certificate');
    Route::post('/publication/{publication}/bundle', [LostCardSimulationController::class, 'issueBundle'])->middleware('throttle:15,1')->name('bundle.issue');
    Route::get('/bundles/{bundle}', [LostCardSimulationController::class, 'showBundle'])->name('bundle.show');
    Route::get('/bundles/{bundle}/pdf', [LostCardSimulationController::class, 'downloadBundlePdf'])->name('bundle.pdf');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin/simulations/lost-card')->name('admin.simulations.lost-card.')->group(function () {
    Route::get('/', [AdminLostCardSimulationController::class, 'index'])->name('index');
    Route::post('/publications/{publication}/regenerate', [AdminLostCardSimulationController::class, 'regeneratePublication'])->middleware('throttle:15,1')->name('publications.regenerate');
    Route::post('/bundles/{bundle}/regenerate', [AdminLostCardSimulationController::class, 'regenerateBundle'])->middleware('throttle:15,1')->name('bundles.regenerate');
});

Route::get('/citizen/lost-cards', [LostCardController::class, 'index'])
    ->middleware(['auth', 'role:citizen'])->name('citizen.lost-cards.index');

Route::middleware(['auth', 'role:citizen'])
    ->prefix('citizen')
    ->name('citizen.')
    ->group(function () {

        Route::get('/identity-renewal/start', [IdentityRenewalController::class, 'start'])->name('identity-renewal.start');
        Route::post('/lost-cards/verify-documents', [LostCardReplacementJourneyController::class, 'verifyDocuments'])->middleware('throttle:15,1')->name('lost-cards.sim.verify-documents');
        Route::post('/lost-cards/verify-otp', [LostCardReplacementJourneyController::class, 'verifyOtp'])->middleware('throttle:15,1')->name('lost-cards.sim.verify-otp');
        Route::post('/lost-cards/submit-replacement', [LostCardReplacementJourneyController::class, 'submitReplacement'])->middleware('throttle:10,1')->name('lost-cards.sim.submit');
        Route::post('/lost-cards/reset-journey', [LostCardReplacementJourneyController::class, 'resetJourney'])->name('lost-cards.sim.reset');
        Route::post('/lost-cards', [LostCardController::class, 'report'])->middleware('throttle:10,1,lost-card-report:')->name('lost-cards.report');
        Route::get('/lost-cards/{case}', [LostCardController::class, 'show'])->name('lost-cards.show');
        Route::post('/lost-cards/{case}/confirm', [LostCardController::class, 'confirm'])->middleware('throttle:20,1,lost-card-confirm:')->name('lost-cards.confirm');
        Route::get('/lost-cards/{case}/replacement', [LostCardController::class, 'form'])->name('lost-cards.form');
        Route::post('/lost-cards/{case}/replacement/send-otp', [LostCardController::class, 'sendOtp'])->middleware('throttle:10,1,lost-card-otp:')->name('lost-cards.send-otp');
        Route::post('/lost-cards/{case}/replacement/verify-otp', [LostCardController::class, 'verifyOtp'])->middleware('throttle:15,1,lost-card-verify:')->name('lost-cards.verify-otp');
        Route::post('/lost-cards/{case}/replacement/save', [LostCardController::class, 'saveStep'])->middleware('throttle:30,1,lost-card-save:')->name('lost-cards.save');
        Route::post('/lost-cards/{case}/replacement', [LostCardController::class, 'submit'])->middleware('throttle:10,1,lost-card-submit:')->name('lost-cards.submit');
        Route::get('/lost-cards/{case}/verify/{agency}', [LostCardController::class, 'verify'])->whereIn('agency', ['police', 'newspaper'])->middleware('throttle:30,1')->name('lost-cards.verify');
        Route::get('/identity-renewal/{form}', [IdentityRenewalController::class, 'show'])->name('identity-renewal.show');
        Route::get('/identity-renewal/{form}/pickup-form.pdf', [IdentityRenewalController::class, 'pickupForm'])
            ->middleware('throttle:12,1')->name('identity-renewal.pickup-form');
        Route::post('/identity-renewal/{form}', [IdentityRenewalController::class, 'save'])->middleware('throttle:30,1')->name('identity-renewal.save');
        Route::get('/identity-card', [IdentityCardFormController::class, 'index'])->name('identity-card.index');
        Route::get('/identity-card/start', [IdentityCardFormController::class, 'start'])->name('identity-card.start');
        Route::post('/birth-certificates/lookup-parent', [BirthCertificateController::class, 'lookupParent'])->middleware('throttle:20,1')->name('birth-certificates.lookup-parent');
        Route::post('/birth-certificates/lookup-representative', [BirthCertificateController::class, 'lookupRepresentative'])->middleware('throttle:20,1')->name('birth-certificates.lookup-representative');
        Route::post('/birth-certificates/lookup-witness', [BirthCertificateController::class, 'lookupWitness'])->middleware('throttle:20,1')->name('birth-certificates.lookup-witness');
        Route::post('/birth-certificates/witnesses', [BirthCertificateController::class, 'storeWitness'])->middleware('throttle:15,1')->name('birth-certificates.witnesses.store');
        Route::get('/birth-certificates/witnesses/{witness}/selfie', [BirthCertificateController::class, 'witnessSelfie'])->whereNumber('witness')->name('birth-certificates.witnesses.selfie');
        Route::post('/birth-certificates/drafts', [BirthCertificateController::class, 'saveDraft'])->middleware('throttle:20,1')->name('birth-certificates.drafts.store');
        Route::post('/identity-card', [IdentityCardFormController::class, 'store'])->middleware('throttle:10,1,identity-card-create:')->name('identity-card.store');
        Route::get('/identity-card/{form}', [IdentityCardFormController::class, 'show'])->name('identity-card.show');
        Route::post('/identity-card/{form}/witness-lookup', [IdentityCardFormController::class, 'lookupWitness'])->middleware('throttle:10,1,identity-card-witness-lookup:')->name('identity-card.witness.lookup');
        Route::post('/identity-card/{form}', [IdentityCardFormController::class, 'save'])->middleware('throttle:30,1,identity-card-save:')->name('identity-card.save');
        Route::post('/identity-card/{form}/submit', [IdentityCardFormController::class, 'submit'])->middleware('throttle:10,1,identity-card-submit:')->name('identity-card.submit');
        Route::post('/identity-card/{form}/attestation', [IdentityAttestationController::class, 'store'])->middleware('throttle:10,1,identity-card-attestation:')->name('identity-card.attestation.store');

        Route::get('/dashboard', [WorkspaceController::class, 'citizen'])->name('dashboard');
        Route::get('/reports', [CitizenPortalFeaturesController::class, 'reports'])->name('reports');
        Route::get('/digital-documents', [CitizenPortalFeaturesController::class, 'digitalDocuments'])->name('digital-documents');
        Route::patch('/contact-profile', [CitizenPortalFeaturesController::class, 'updateContact'])->middleware('throttle:20,1')->name('contact.update');

        Route::get('/account/status', [CitizenAccountController::class, 'status'])->name('account.status');
        Route::post('/account/mock-face', [MockActivationController::class, 'capture'])->middleware('throttle:6,1,mock-face:')->name('account.mock-face');
        Route::post('/account/mock-correction', [MockActivationController::class, 'correct'])->middleware('throttle:6,1,mock-correction:')->name('account.mock-correction');
        Route::post('/account/activation-request', [CitizenAccountController::class, 'submit'])->middleware('throttle:6,1')->name('account.activation-request');
        Route::post('/account/activation/code', [RemoteActivationController::class, 'send'])->middleware('throttle:6,1')->name('account.remote.code');
        Route::post('/account/activation/verify', [RemoteActivationController::class, 'verify'])->middleware('throttle:10,1')->name('account.remote.verify');
        Route::post('/account/activation/documents', [RemoteActivationController::class, 'submit'])->middleware('throttle:6,1')->name('account.remote.submit');
        Route::get('/services/{service}/attachments', [CitizenAttachmentController::class, 'index'])->name('services.attachments.index');
        Route::post('/services/{service}/attachments', [CitizenAttachmentController::class, 'store'])->middleware('throttle:20,1')->name('services.attachments.store');
        Route::get('/applications/{id}/attachments', [CitizenAttachmentController::class, 'application'])->name('applications.attachments.index');
        Route::post('/applications/{id}/attachments', [CitizenAttachmentController::class, 'storeForApplication'])->middleware('throttle:20,1')->name('applications.attachments.store');
        Route::delete('/attachments/{attachment}', [CitizenAttachmentController::class, 'destroy'])->name('attachments.destroy');
        Route::get('/applications', [ApplicationTrackingController::class, 'index'])->name('applications.index');
        Route::get('/demo-postal', [CitizenDemoPostalController::class, 'show'])->name('demo-postal.show');
        Route::post('/demo-postal/pay', [CitizenDemoPostalController::class, 'pay'])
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

        // رحلة تجديد رخصة القيادة الإلكترونية (بأسلوب أبشر)
        Route::prefix('license-renewal')->name('license-renewal.')->controller(LicenseRenewalController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/portrait', 'portrait')->name('portrait');
            Route::post('/progress', 'saveProgress')->middleware('throttle:60,1')->name('progress');
            Route::post('/violations/{violation}/otp', 'requestViolationOtp')->middleware('throttle:20,1')->name('violations.otp');
            Route::post('/violations/{violation}/confirm', 'confirmViolationPayment')->middleware('throttle:20,1')->name('violations.confirm');
            Route::get('/violations/{violation}/receipt.pdf', 'violationReceipt')->name('violations.receipt');
            Route::post('/verify-medical', 'verifyMedical')->middleware('throttle:20,1')->name('verify-medical');
            Route::post('/prepare', 'prepare')->middleware('throttle:20,1')->name('prepare');
            Route::post('/{application}/confirm', 'confirm')->middleware('throttle:20,1')->name('confirm');
        });

        // مسارات محاكاة الدفع عبر المحافظ الإلكترونية
        Route::get('/applications/{application}/payment-details', [MockWalletPaymentController::class, 'details'])->name('applications.payment-details');
        Route::post('/applications/{application}/payment-otp', [MockWalletPaymentController::class, 'requestOtp'])->middleware('throttle:20,1')->name('applications.payment-otp');
        Route::post('/applications/{application}/payment-verify', [MockWalletPaymentController::class, 'verifyPayment'])->middleware('throttle:20,1')->name('applications.payment-verify');
        Route::post('/applications/{application}/payment-cancel', [MockWalletPaymentController::class, 'cancelPayment'])->middleware('throttle:20,1')->name('applications.payment-cancel');
        Route::post('/mock-wallets/{account}/topup', [MockWalletPaymentController::class, 'topUpWallet'])->middleware('throttle:20,1')->name('mock-wallets.topup');

    });

// =====================================================
// صفحات الموظف
// =====================================================

Route::middleware(['auth', 'role:employee'])
    ->prefix('employee')
    ->name('employee.')
    ->group(function () {

        Route::get('/dashboard', [WorkspaceController::class, 'employee'])->name('dashboard');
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

        // رحلة تجديد رخصة القيادة الإلكترونية (بأسلوب أبشر)
        Route::prefix('license-renewal')->name('license-renewal.')->controller(LicenseRenewalController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/portrait', 'portrait')->name('portrait');
            Route::post('/progress', 'saveProgress')->middleware('throttle:60,1')->name('progress');
            Route::post('/violations/{violation}/otp', 'requestViolationOtp')->middleware('throttle:20,1')->name('violations.otp');
            Route::post('/violations/{violation}/confirm', 'confirmViolationPayment')->middleware('throttle:20,1')->name('violations.confirm');
            Route::get('/violations/{violation}/receipt.pdf', 'violationReceipt')->name('violations.receipt');
            Route::post('/verify-medical', 'verifyMedical')->middleware('throttle:20,1')->name('verify-medical');
            Route::post('/prepare', 'prepare')->middleware('throttle:20,1')->name('prepare');
            Route::post('/{application}/confirm', 'confirm')->middleware('throttle:20,1')->name('confirm');
        });

        // مسارات محاكاة الدفع عبر المحافظ الإلكترونية
        Route::get('/applications/{application}/payment-details', [MockWalletPaymentController::class, 'details'])->name('applications.payment-details');
        Route::post('/applications/{application}/payment-otp', [MockWalletPaymentController::class, 'requestOtp'])->middleware('throttle:20,1')->name('applications.payment-otp');
        Route::post('/applications/{application}/payment-verify', [MockWalletPaymentController::class, 'verifyPayment'])->middleware('throttle:20,1')->name('applications.payment-verify');
        Route::post('/applications/{application}/payment-cancel', [MockWalletPaymentController::class, 'cancelPayment'])->middleware('throttle:20,1')->name('applications.payment-cancel');
        Route::post('/mock-wallets/{account}/topup', [MockWalletPaymentController::class, 'topUpWallet'])->middleware('throttle:20,1')->name('mock-wallets.topup');
        Route::get('/attachments', [CitizenAttachmentController::class, 'employeeIndex'])->name('attachments.index');
        Route::patch('/attachments/{attachment}/review', [CitizenAttachmentController::class, 'review'])->name('attachments.review');
        Route::get('/birth-certificates/witnesses/{witness}/selfie', [BirthCertificateController::class, 'employeeWitnessSelfie'])->whereNumber('witness')->name('birth-certificates.witnesses.selfie');
        Route::post('/birth-certificates/{application}/administrative-data', [BirthCertificateController::class, 'completeAdministrativeData'])->whereNumber('application')->middleware('throttle:20,1')->name('birth-certificates.administrative.update');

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
        Route::post('/accounts/{citizen}/review', [RemoteActivationController::class, 'review'])->middleware('throttle:10,1')->name('accounts.review');
        Route::post('/accounts/{citizen}/mock-review', [MockActivationController::class, 'review'])->middleware('throttle:10,1')->name('accounts.mock-review');
        Route::post('/accounts/{citizen}/mock-registry-check', [MockActivationController::class, 'checkRegistry'])->middleware('throttle:20,1')->name('accounts.mock-registry-check');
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
// صفحات المدير والخدمات المشتركة
// =====================================================

require __DIR__.'/admin.php';

require __DIR__.'/licensing.php';
