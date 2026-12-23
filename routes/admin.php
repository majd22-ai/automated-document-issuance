<?php

use App\Http\Controllers\AdminGovernmentServiceController;
use App\Http\Controllers\AdminLicenseRenewalSettingController;
use App\Http\Controllers\AdminMockPaymentController;
use App\Http\Controllers\AdminRequestController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\EmployeeManagementController;
use App\Http\Controllers\EmployeeNotificationController;
use App\Http\Controllers\LostCardController;
use App\Http\Controllers\MockActivationController;
use App\Http\Controllers\MockCivilRegistryController;
use App\Http\Controllers\NeighborhoodOfficialController;
use App\Http\Controllers\OperationalReportController;
use App\Http\Controllers\PassportAdminController;
use App\Http\Controllers\PassportApplicationController;
use App\Http\Controllers\ReviewPermissionController;
use App\Http\Controllers\SimulationCenterController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/notifications', [EmployeeNotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [EmployeeNotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{id}/read', [EmployeeNotificationController::class, 'read'])->whereUuid('id')->name('notifications.read');

        Route::get('/neighborhood-officials', [NeighborhoodOfficialController::class, 'index'])->name('neighborhood-officials.index');
        Route::get('/neighborhood-officials/suggestions', [NeighborhoodOfficialController::class, 'suggestions'])->middleware('throttle:90,1')->name('neighborhood-officials.suggestions');
        Route::get('/mock-systems', [MockActivationController::class, 'systems'])->name('mock-systems.index');
        Route::get('/mock-systems/{person}/portrait', [MockActivationController::class, 'registryPortrait'])->whereNumber('person')->name('mock-systems.portrait');
        Route::get('/mock-civil-registry', [MockCivilRegistryController::class, 'index'])->name('mock-civil-registry.index');
        Route::patch('/mock-civil-registry/{person}/account', [MockCivilRegistryController::class, 'reassignAccount'])
            ->whereNumber('person')->middleware('throttle:10,1')->name('mock-civil-registry.account');
        Route::get('/mock-civil-registry/{person}', [MockCivilRegistryController::class, 'show'])->whereNumber('person')->name('mock-civil-registry.show');
        Route::get('/simulations', [SimulationCenterController::class, 'index'])->name('simulations.index');
        Route::post('/neighborhood-officials', [NeighborhoodOfficialController::class, 'store'])->middleware('throttle:20,1')->name('neighborhood-officials.store');
        Route::post('/neighborhood-officials/generate-demo', [NeighborhoodOfficialController::class, 'generate'])->middleware('throttle:5,1')->name('neighborhood-officials.generate');
        Route::post('/neighborhood-officials/{official}/demo-password', [NeighborhoodOfficialController::class, 'demoPassword'])->middleware('throttle:10,1')->name('neighborhood-officials.demo-password');
        Route::patch('/neighborhood-officials/{official}', [NeighborhoodOfficialController::class, 'update'])->name('neighborhood-officials.update');

        Route::get('/dashboard', [OperationalReportController::class, 'index'])->name('dashboard');
        Route::get('/requests', [AdminRequestController::class, 'index'])->name('requests.index');
        Route::get('/requests/{id}', [AdminRequestController::class, 'show'])->whereNumber('id')->name('requests.show');
        Route::post('/requests/{id}/status', [AdminRequestController::class, 'updateStatus'])->whereNumber('id')->middleware('throttle:30,1')->name('requests.status');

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

        Route::get('/mock-payments', [AdminMockPaymentController::class, 'index'])->name('mock-payments.index');
        Route::get('/mock-payments/export', [AdminMockPaymentController::class, 'export'])->middleware('throttle:10,1')->name('mock-payments.export');
        Route::post('/mock-payments/{payment}/refund', [AdminMockPaymentController::class, 'refund'])->middleware('throttle:20,1')->name('mock-payments.refund');
        Route::post('/mock-wallets/{account}/topup', [AdminMockPaymentController::class, 'topUp'])->middleware('throttle:20,1')->name('mock-wallets.topup');
        Route::patch('/mock-wallets/{account}/status', [AdminMockPaymentController::class, 'updateWalletStatus'])->middleware('throttle:20,1')->name('mock-wallets.status');

        Route::get('/license-renewal-settings', [AdminLicenseRenewalSettingController::class, 'index'])->name('license-renewal-settings.index');
        Route::post('/license-renewal-settings', [AdminLicenseRenewalSettingController::class, 'store'])->middleware('throttle:20,1')->name('license-renewal-settings.store');
        Route::patch('/license-renewal-settings/{setting}', [AdminLicenseRenewalSettingController::class, 'update'])->middleware('throttle:20,1')->name('license-renewal-settings.update');
    });

foreach (['admin', 'employee'] as $staffRole) {
    Route::middleware(['auth', 'role:'.$staffRole])->prefix($staffRole.'/lost-cards')->name($staffRole.'.lost-cards.')
        ->controller(LostCardController::class)->group(function () {
            Route::get('/', 'staff')->name('index');
            Route::get('/{case}', 'staff')->name('show');
            Route::post('/{case}/police', 'police')->middleware('throttle:20,1')->name('police');
            Route::post('/{case}/notice', 'notice')->middleware('throttle:20,1')->name('notice');
            Route::post('/{case}/publish', 'publish')->middleware('throttle:20,1')->name('publish');
            Route::get('/{case}/verify/{agency}', 'verify')->whereIn('agency', ['police', 'newspaper'])->middleware('throttle:30,1')->name('verify');
        });
}

Route::middleware(['auth', 'role:admin'])->prefix('admin/passport')->name('admin.passport.')
    ->controller(PassportAdminController::class)->group(function () {
        Route::get('/manage', 'index')->name('manage');
        Route::post('/manage', 'store')->name('manage.store');
    });

foreach (['citizen', 'employee', 'admin'] as $passportRole) {
    Route::middleware(['auth', 'role:'.$passportRole])->prefix($passportRole.'/passport')->name($passportRole.'.passport.')
        ->controller(PassportApplicationController::class)->group(function () use ($passportRole) {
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
